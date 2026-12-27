<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * One column that holds a text in several languages: {"ar": "العيون", "en": "Eyes"}
 *
 * Reading it gives the text in the patient's language, or in Arabic when that one is missing.
 *
 * @implements CastsAttributes<string|null, array<string, string>>
 */
class Translated implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $texts = json_decode($value ?? '', true);

        return $texts[app()->getLocale()] ?? $texts[config('app.fallback_locale')] ?? null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE);
    }
}
