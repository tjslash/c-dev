<?php

use App\Filament\Resources\Products\SpecificationDocumentException;
use App\Filament\Resources\Products\SpecificationDocumentText;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

function specificationPdf(string $pageContent): string
{
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Length '.strlen($pageContent)." >>\nstream\n".$pageContent."\nendstream",
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    foreach (array_slice($offsets, 1) as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

it('extracts text from a PDF', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.pdf', specificationPdf('BT /F1 12 Tf 72 720 Td (Weight: 25 kg) Tj ET'));

    $text = app(SpecificationDocumentText::class)->extract($file);

    expect($text)->toContain('Weight: 25 kg');
});

it('reports when a PDF has no text layer', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.pdf', specificationPdf(''));

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'OCR');
});

it('reports a damaged PDF', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.pdf', '%PDF-1.4 invalid');

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'Не удалось прочитать PDF');
});

it('extracts RTF text', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.rtf', '{\rtf1\ansi Weight: 25 kg\par}');

    $text = app(SpecificationDocumentText::class)->extract($file);

    expect($text)->toContain('Weight: 25 kg');
});

it('rejects invalid legacy Word documents', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.doc', 'invalid');

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'Не удалось прочитать DOC-документ');
});

it('extracts text from all spreadsheet sheets', function (string $extension, string $writer): void {
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('Engine')->setCellValue('A1', 'Мощность')->setCellValue('B1', 220);
    $spreadsheet->createSheet()->setTitle('尺寸')->setCellValue('A1', '宽度')->setCellValue('B1', 2500);
    $temporary = tmpfile();
    $path = stream_get_meta_data($temporary)['uri'];
    IOFactory::createWriter($spreadsheet, $writer)->save($path);
    $file = new UploadedFile($path, "specification.{$extension}", null, null, true);

    $text = app(SpecificationDocumentText::class)->extract($file);

    expect($text)->toContain('Engine', 'Мощность', '220', '尺寸', '宽度', '2500');
    $spreadsheet->disconnectWorksheets();
    fclose($temporary);
})->with([
    'xlsx' => ['xlsx', 'Xlsx'],
    'xls' => ['xls', 'Xls'],
    'ods' => ['ods', 'Ods'],
]);

it('rejects empty spreadsheets instead of treating sheet names as content', function (): void {
    $spreadsheet = new Spreadsheet;
    $temporary = tmpfile();
    $path = stream_get_meta_data($temporary)['uri'];
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);
    $file = new UploadedFile($path, 'specification.xlsx', null, null, true);

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'В документе не найден текст');

    $spreadsheet->disconnectWorksheets();
    fclose($temporary);
});

it('reports a damaged spreadsheet', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.xls', 'invalid');

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'Не удалось прочитать таблицу');
});

it('extracts paragraphs from word processing documents', function (string $extension, string $entry, string $xml): void {
    $temporary = tmpfile();
    $path = stream_get_meta_data($temporary)['uri'];
    $archive = new ZipArchive;
    expect($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $archive->addFromString($entry, $xml);
    $archive->close();
    $file = new UploadedFile($path, "specification.{$extension}", null, null, true);

    $text = app(SpecificationDocumentText::class)->extract($file);

    expect($text)->toContain('Мощность', '220', '重量', '2500');
    fclose($temporary);
})->with([
    'docx' => ['docx', 'word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Мощность 220</w:t></w:r></w:p><w:p><w:r><w:t>重量 2500</w:t></w:r></w:p></w:body></w:document>'],
    'odt' => ['odt', 'content.xml', '<office:document xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0" xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"><text:p>Мощность 220</text:p><text:p>重量 2500</text:p></office:document>'],
]);

it('rejects office documents with XML entity declarations', function (): void {
    $temporary = tmpfile();
    $path = stream_get_meta_data($temporary)['uri'];
    $archive = new ZipArchive;
    expect($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $archive->addFromString('word/document.xml', '<!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><foo>&xxe;</foo>');
    $archive->close();
    $file = new UploadedFile($path, 'specification.docx', null, null, true);

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))->toThrow(SpecificationDocumentException::class);
    fclose($temporary);
});

it('rejects documents that contain no readable text', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.txt', " \n");

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'В документе не найден текст');
});

it('rejects extracted text that is too large rather than silently truncating it', function (): void {
    $file = UploadedFile::fake()->createWithContent('specification.txt', str_repeat('a', 200_001));

    expect(fn () => app(SpecificationDocumentText::class)->extract($file))
        ->toThrow(SpecificationDocumentException::class, 'Текст документа слишком большой');
});
