<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Resources\Products\ProductSpecificationAnalyzer;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Products\SpecificationDocumentException;
use App\Models\Product;
use Asignua\FilamentRelationManagerTabs\RelationManagerTab;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Ai\Exceptions\AiException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->persistTab()
                    ->tabs([
                        Tab::make('Основные настройки')
                            ->columns(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Название')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('slug')
                                    ->label('Алиас')
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->columnSpanFull(),
                                Select::make('category_id')
                                    ->relationship('category', 'title')
                                    ->label('Категория')
                                    ->required()
                                    ->rules([Rule::exists('categories', 'id')])
                                    ->preload()
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set) => $set('confirm_discard_characteristics', false)),
                                Checkbox::make('confirm_discard_characteristics')
                                    ->label('При сохранении несовместимые характеристики будут удалены. Подтверждаю.')
                                    ->visible(fn (Get $get, ?Product $record): bool => ProductCharacteristics::hasDiscardedValues(
                                        $get('category_id'), $record, $get('characteristic_values'),
                                    ))
                                    ->accepted()
                                    ->dehydrated(false),
                                Select::make('manufacturer_id')
                                    ->relationship('manufacturer', 'title')
                                    ->label('Производитель')
                                    ->nullable()
                                    ->rules([Rule::exists('manufacturers', 'id')])
                                    ->preload()
                                    ->searchable(),
                                RichEditor::make('description')
                                    ->label('Описание')
                                    ->nullable()
                                    ->columnSpanFull(),
                                Toggle::make('in_stock')
                                    ->label('В наличии')
                                    ->required(),
                                Toggle::make('is_active')
                                    ->label('Активен')
                                    ->required(),
                            ]),
                        Tab::make('Характеристики')
                            ->schema([
                                Group::make()
                                    ->columns(2)
                                    ->schema(fn (Get $get): array => ProductCharacteristics::fields($get('category_id')))
                                    ->columnSpanFull(),
                                FileUpload::make('ai-characteristics')
                                    ->label('AI-анализ характеристик')
                                    ->nullable()
                                    ->extraFieldWrapperAttributes(['class' => 'fi-color fi-color-info fi-sc-callout fi-callout'])
                                    ->extraAttributes(['style' => 'border: 1px solid #bfdbfe'])
                                    ->helperText('Загрузите PDF, DOC/DOCX, XLS/XLSX, CSV или текстовую спецификацию. Текст будет извлечен локально и передан AI. Сканированные документы без текста не поддерживаются. Файл будет удален после анализа, а значения сохраняются только после нажатия «Сохранить».')
                                    ->acceptedFileTypes([
                                        'application/pdf',
                                        'application/msword',
                                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                        'application/vnd.ms-excel',
                                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                        'text/csv',
                                        'application/csv',
                                        'text/plain',
                                        'application/rtf',
                                        'text/rtf',
                                        'application/vnd.oasis.opendocument.text',
                                        'application/vnd.oasis.opendocument.spreadsheet',
                                    ])
                                    ->maxSize(40_960)
                                    ->storeFiles(false)
                                    ->dehydrated(false)
                                    ->afterStateUpdated(function (?TemporaryUploadedFile $state, Get $get, Set $set): void {
                                        if (! $state) {
                                            return;
                                        }

                                        try {
                                            $values = app(ProductSpecificationAnalyzer::class)->analyze($state, $get('category_id'));

                                            if ($values === []) {
                                                Notification::make()
                                                    ->title('Не удалось найти характеристики в документе')
                                                    ->body('Проверьте выбранную категорию и содержимое спецификации.')
                                                    ->warning()
                                                    ->send();

                                                return;
                                            }

                                            foreach ($values as $characteristicId => $value) {
                                                $set("characteristic_values.{$characteristicId}", $value);
                                            }

                                            Notification::make()
                                                ->title('Характеристики заполнены')
                                                ->body('Проверьте предложенные значения и сохраните товар, чтобы подтвердить их.')
                                                ->success()
                                                ->send();
                                        } catch (SpecificationDocumentException $exception) {
                                            report($exception);

                                            Notification::make()
                                                ->title('Не удалось прочитать документ')
                                                ->body($exception->getMessage())
                                                ->danger()
                                                ->send();
                                        } catch (AiException|ConnectionException|RequestException $exception) {
                                            report($exception);

                                            Notification::make()
                                                ->title('Не удалось проанализировать документ')
                                                ->body('Проверьте настройки и доступность AI-провайдера, затем попробуйте еще раз.')
                                                ->danger()
                                                ->send();
                                        } finally {
                                            $state->delete();
                                            $set('ai-characteristics', null);
                                        }
                                    }),
                            ]),
                        RelationManagerTab::make(
                            VariantsRelationManager::class,
                            label: 'Комплектации',
                        ),
                        Tab::make('Изображения')
                            ->schema([
                                Repeater::make('images')
                                    ->label('Изображения')
                                    ->relationship()
                                    ->defaultItems(0)
                                    ->table([
                                        TableColumn::make('Изображение'),
                                        TableColumn::make('Альтернативный текст'),
                                        TableColumn::make('Главное'),
                                    ])
                                    ->schema([
                                        FileUpload::make('file_path')
                                            ->label('Изображение')
                                            ->image()
                                            ->imagePreviewHeight('150')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->directory('products')
                                            ->openable()
                                            ->downloadable()
                                            ->required(),
                                        TextInput::make('alt')
                                            ->label('Альтернативный текст')
                                            ->nullable()
                                            ->maxLength(255),
                                        Toggle::make('is_main')
                                            ->label('Главное')
                                            ->default(false)
                                            ->fixIndistinctState(),
                                    ])
                                    ->addActionLabel('Добавить изображение')
                                    ->orderColumn('sort_order')
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('Документы')
                            ->schema([
                                Repeater::make('documents')
                                    ->label('Документы')
                                    ->relationship()
                                    ->defaultItems(0)
                                    ->table([
                                        TableColumn::make('Документ'),
                                        TableColumn::make('Название'),
                                    ])
                                    ->schema([
                                        FileUpload::make('file_path')
                                            ->label('Документ')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->directory('documents')
                                            ->openable()
                                            ->downloadable()
                                            ->required(),
                                        TextInput::make('title')
                                            ->label('Название')
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->addActionLabel('Добавить документ')
                                    ->orderColumn('sort_order')
                                    ->columnSpanFull()
                                    ->mutateRelationshipDataBeforeCreateUsing(
                                        fn (array $data): array => self::withDocumentMetadata($data),
                                    )
                                    ->mutateRelationshipDataBeforeSaveUsing(
                                        fn (array $data): array => self::withDocumentMetadata($data),
                                    ),
                            ]),
                        Tab::make('SEO')
                            ->schema([
                                TextInput::make('meta_title')
                                    ->label('Мета заголовок')
                                    ->nullable()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                Textarea::make('meta_description')
                                    ->label('Мета описание')
                                    ->nullable()
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Adds metadata (file type and size) to the document data array.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws RuntimeException if the file type cannot be determined or the file size exceeds the limit.
     */
    private static function withDocumentMetadata(array $data): array
    {
        $path = $data['file_path'];
        $extension = Str::lower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === '' || Str::length($extension) > 16) {
            throw new RuntimeException('Не удалось определить тип документа.');
        }

        $size = Storage::disk('public')->size($path);

        if ($size > 4_294_967_295) {
            throw new RuntimeException('Размер документа превышает допустимый.');
        }

        $data['file_type'] = $extension;
        $data['file_size'] = $size;

        return $data;
    }
}
