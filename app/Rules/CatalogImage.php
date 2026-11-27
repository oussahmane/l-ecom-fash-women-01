<?php

namespace App\Rules;

use App\Catalog\ImageStorage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class CatalogImage implements ValidationRule
{
    public function __construct(private bool $requireMinEdge = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || is_string($value)) {
            return;
        }

        if (! $value instanceof UploadedFile) {
            $fail(__('admin.images.type'));

            return;
        }

        try {
            app(ImageStorage::class)->inspect($value, $this->requireMinEdge);
        } catch (ValidationException $exception) {
            $fail($exception->validator->errors()->first() ?: __('admin.images.type'));
        }
    }
}
