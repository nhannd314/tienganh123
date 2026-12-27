<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Illuminate\Support\Facades\Storage;

/**
 * A file to download, such as a worksheet: the editor's own attachments only take images.
 */
class FileBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'file';
    }

    public static function getLabel(): string
    {
        return 'Tệp đính kèm';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('Upload a document, spreadsheet, slide deck or zip file.')
            ->schema([
                FileUpload::make('file')
                    ->label('File')
                    ->disk('public')
                    ->directory('lessons/homework-files')
                    ->visibility('public')
                    ->storeFileNamesIn('file_name')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        'text/plain',
                        'application/zip',
                        'application/x-zip-compressed',
                    ])
                    ->maxSize(10240)
                    ->required(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        return 'Tệp: '.self::name($config);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return view('filament.forms.components.rich-editor.rich-content-custom-blocks.file.preview', [
            'url' => self::url($config),
            'name' => self::name($config),
        ])->render();
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        return view('filament.forms.components.rich-editor.rich-content-custom-blocks.file.index', [
            'url' => self::url($config),
            'name' => self::name($config),
        ])->render();
    }

    /**
     * The name the file was uploaded with, else its stored name.
     *
     * @param  array<string, mixed>  $config
     */
    private static function name(array $config): string
    {
        $name = $config['file_name'] ?? null;
        $name = is_array($name) ? reset($name) : $name;

        return is_string($name) && filled($name) ? $name : basename((string) self::path($config));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function path(array $config): ?string
    {
        $file = $config['file'] ?? null;
        $file = is_array($file) ? reset($file) : $file;

        return is_string($file) && filled($file) ? $file : null;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function url(array $config): ?string
    {
        $path = self::path($config);

        return $path === null ? null : Storage::disk('public')->url($path);
    }
}
