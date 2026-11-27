<?php

namespace App\Catalog;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ImageStorage
{
    public const MAX_BYTES = 4 * 1024 * 1024;

    public const MAX_EDGE = 6000;

    public const MIN_PRODUCT_EDGE = 600;

    /**
     * @var array<string, string>
     */
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @return array{width: int, height: int, mime: string, extension: string}
     */
    public function inspect(UploadedFile $file, bool $requireMinEdge): array
    {
        if ($file->getSize() === false || $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'image' => __('admin.images.too_large'),
            ]);
        }

        $path = $file->getRealPath();
        $mime = $path ? (new \finfo(FILEINFO_MIME_TYPE))->file($path) : false;

        if (! is_string($mime) || ! isset(self::MIME_EXTENSIONS[$mime])) {
            throw ValidationException::withMessages([
                'image' => __('admin.images.type'),
            ]);
        }

        $info = $path ? @getimagesize($path) : false;

        if ($info === false) {
            throw ValidationException::withMessages([
                'image' => __('admin.images.type'),
            ]);
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $longest = max($width, $height);
        $shortest = min($width, $height);

        if ($longest > self::MAX_EDGE || ($requireMinEdge && $shortest < self::MIN_PRODUCT_EDGE)) {
            throw ValidationException::withMessages([
                'image' => __('admin.images.dimensions'),
            ]);
        }

        return [
            'width' => $width,
            'height' => $height,
            'mime' => $mime,
            'extension' => self::MIME_EXTENSIONS[$mime],
        ];
    }

    public function store(UploadedFile $file, string $directory, bool $requireMinEdge): string
    {
        $inspected = $this->inspect($file, $requireMinEdge);
        $name = $directory.'/'.Str::uuid().'.'.$inspected['extension'];

        Storage::disk('uploads')->putFileAs(
            $directory,
            $file,
            basename($name),
        );

        return $name;
    }

    public function delete(?string $path): void
    {
        if ($path === null || $path === '' || str_contains($path, '..')) {
            return;
        }

        Storage::disk('uploads')->delete($path);
    }

    public function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk('uploads')->url($path);
    }
}
