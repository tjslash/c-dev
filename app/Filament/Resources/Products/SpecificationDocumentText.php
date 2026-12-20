<?php

namespace App\Filament\Resources\Products;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Exception;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use TextAtAnyCost\Exception\ParseException;
use TextAtAnyCost\Parser\RtfParser;
use ZipArchive;

class SpecificationDocumentText
{
    private const MAX_TEXT_LENGTH = 200_000;

    private const MAX_UNCOMPRESSED_SIZE = 100_000_000;

    public function extract(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $content = $file->get();

        if ($content === false) {
            throw new SpecificationDocumentException('Не удалось прочитать загруженный документ.');
        }

        if ($extension === 'pdf') {
            try {
                $text = (new Parser)->parseContent($content)->getText();
            } catch (Exception $exception) {
                if ($exception::class !== Exception::class) {
                    throw $exception;
                }

                throw new SpecificationDocumentException('Не удалось прочитать PDF-документ. Проверьте, что он не поврежден и не защищен.', previous: $exception);
            }
        } elseif ($extension === 'rtf') {
            try {
                $text = (new RtfParser)->parseString($content);
            } catch (ParseException $exception) {
                throw new SpecificationDocumentException('Не удалось прочитать RTF-документ.', previous: $exception);
            }
        } elseif (in_array($extension, ['txt', 'csv'], true)) {
            $text = $content;
        } else {
            $temporary = tmpfile();

            if ($temporary === false) {
                throw new SpecificationDocumentException('Не удалось создать временный файл для обработки документа.');
            }

            try {
                if (fwrite($temporary, $content) !== strlen($content)) {
                    throw new SpecificationDocumentException('Не удалось прочитать загруженный документ.');
                }

                $path = stream_get_meta_data($temporary)['uri'] ?? null;
                if (! is_string($path)) {
                    throw new SpecificationDocumentException('Не удалось открыть временный файл.');
                }
                $text = match ($extension) {
                    'doc' => $this->extractDoc($path),
                    'docx', 'odt' => $this->extractWordXml($path, $extension),
                    'xls', 'xlsx', 'ods' => $this->extractSpreadsheet($path, $extension),
                    default => throw new SpecificationDocumentException('Формат документа не поддерживается.'),
                };
            } finally {
                fclose($temporary);
            }
        }

        if (! mb_check_encoding($text, 'UTF-8')) {
            throw new SpecificationDocumentException('Не удалось прочитать текст документа в кодировке UTF-8.');
        }

        $text = trim($text);

        if ($text === '') {
            throw new SpecificationDocumentException('В документе не найден текст. Для сканов требуется распознавание текста (OCR).');
        }

        if (mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            throw new SpecificationDocumentException('Текст документа слишком большой для анализа. Разделите документ на части.');
        }

        return $text;
    }

    private function extractDoc(string $path): string
    {
        $php = (new PhpExecutableFinder)->find(false);
        if ($php === false) {
            throw new SpecificationDocumentException('Для обработки DOC-документов требуется PHP CLI.');
        }

        $process = new Process([
            $php,
            '-d',
            'memory_limit=128M',
            '-r',
            'require $argv[1]; echo (new \TextAtAnyCost\Parser\DocParser)->extractText($argv[2]);',
            base_path('vendor/autoload.php'),
            $path,
        ]);
        $process->setTimeout(20);

        try {
            $process->run();
        } catch (ProcessTimedOutException $exception) {
            throw new SpecificationDocumentException('Превышено время обработки DOC-документа.', previous: $exception);
        }

        if (! $process->isSuccessful()) {
            throw new SpecificationDocumentException('Не удалось прочитать DOC-документ.');
        }

        return $process->getOutput();
    }

    private function extractWordXml(string $path, string $extension): string
    {
        $zip = $this->openArchive($path);

        try {
            $xml = $zip->getFromName($extension === 'docx' ? 'word/document.xml' : 'content.xml');
        } finally {
            $zip->close();
        }

        if ($xml === false || stripos($xml, '<!DOCTYPE') !== false) {
            throw new SpecificationDocumentException('Не удалось прочитать содержимое документа.');
        }

        $document = new DOMDocument;
        $previousUseInternalErrors = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseInternalErrors);
        }

        if (! $loaded) {
            throw new SpecificationDocumentException('Документ содержит некорректные данные.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
        $paragraphs = $xpath->query($extension === 'docx' ? '//w:p' : '//text:p | //text:h');

        if ($paragraphs === false) {
            throw new SpecificationDocumentException('Не удалось прочитать текст документа.');
        }

        $lines = [];
        foreach ($paragraphs as $paragraph) {
            if ($paragraph instanceof DOMElement) {
                $lines[] = $paragraph->textContent;
            }
        }

        return implode("\n", $lines);
    }

    private function extractSpreadsheet(string $path, string $extension): string
    {
        if ($extension !== 'xls') {
            $this->openArchive($path)->close();
        }

        $reader = IOFactory::createReader(match ($extension) {
            'xls' => 'Xls',
            'xlsx' => 'Xlsx',
            'ods' => 'Ods',
            default => throw new SpecificationDocumentException('Формат таблицы не поддерживается.'),
        });
        $reader->setReadDataOnly(true);
        try {
            $spreadsheet = $reader->load($path);
        } catch (SpreadsheetException $exception) {
            throw new SpecificationDocumentException('Не удалось прочитать таблицу. Проверьте, что документ не поврежден.', previous: $exception);
        }

        try {
            $lines = [];
            $length = 0;
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $lines[] = 'Sheet: '.$sheet->getTitle();
                foreach ($sheet->getCoordinates() as $coordinate) {
                    $cell = $sheet->getCell($coordinate);
                    $value = $cell->getDataType() === DataType::TYPE_FORMULA
                        ? $cell->getOldCalculatedValue()
                        : $cell->getValue();
                    if ($value instanceof RichText) {
                        $value = $value->getPlainText();
                    }
                    if (! is_scalar($value) || (string) $value === '') {
                        continue;
                    }

                    $line = $coordinate.': '.(string) $value;
                    $length += mb_strlen($line);
                    if ($length > self::MAX_TEXT_LENGTH) {
                        throw new SpecificationDocumentException('Текст документа слишком большой для анализа. Разделите документ на части.');
                    }
                    $lines[] = $line;
                }
            }

            return $length === 0 ? '' : implode("\n", $lines);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    private function openArchive(string $path): ZipArchive
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new SpecificationDocumentException('Не удалось открыть документ.');
        }

        $totalSize = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if ($entry === false) {
                $zip->close();
                throw new SpecificationDocumentException('Не удалось прочитать содержимое документа.');
            }
            $totalSize += $entry['size'];
            if ($totalSize > self::MAX_UNCOMPRESSED_SIZE) {
                $zip->close();
                throw new SpecificationDocumentException('Документ слишком велик после распаковки.');
            }
        }

        return $zip;
    }
}
