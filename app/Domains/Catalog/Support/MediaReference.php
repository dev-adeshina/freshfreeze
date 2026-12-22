<?php

namespace App\Domains\Catalog\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;

/**
 * Handles product display media as storage keys or external HTTP(S) URLs.
 * Binary content is never stored in the database.
 */
class MediaReference implements ValidationRule
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'image_disk' => ['nullable', 'string', 'max:50', 'in:'.implode(',', array_keys(config('filesystems.disks', [])))],
            'image_path' => ['nullable', 'string', 'max:500', new self],
        ];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! self::isValidReference($value)) {
            $fail('The :attribute must be a storage key or an http(s) URL.');
        }
    }

    public static function isUrl(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $scheme = parse_url($path, PHP_URL_SCHEME);

        return in_array($scheme, ['http', 'https'], true)
            && filter_var($path, FILTER_VALIDATE_URL) !== false;
    }

    public static function isValidReference(string $path): bool
    {
        if (self::isUrl($path)) {
            return true;
        }

        if (str_contains($path, '://') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return false;
        }

        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/', $path) !== 1) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..' || $segment === '.') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{image_disk: string|null, image_path: string|null}
     */
    public static function normalize(array $attributes): array
    {
        $path = isset($attributes['image_path']) ? trim((string) $attributes['image_path']) : '';

        if ($path === '') {
            return ['image_disk' => null, 'image_path' => null];
        }

        if (self::isUrl($path)) {
            return ['image_disk' => null, 'image_path' => $path];
        }

        $disk = isset($attributes['image_disk']) && $attributes['image_disk'] !== ''
            ? (string) $attributes['image_disk']
            : 'public';

        return ['image_disk' => $disk, 'image_path' => $path];
    }

    public static function resolveUrl(?string $disk, ?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (self::isUrl($path)) {
            return $path;
        }

        if ($disk === null || $disk === '' || ! array_key_exists($disk, config('filesystems.disks', []))) {
            return null;
        }

        return Storage::disk($disk)->url($path);
    }
}
