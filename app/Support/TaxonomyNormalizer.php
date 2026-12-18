<?php

namespace App\Support;

use Illuminate\Support\Str;

class TaxonomyNormalizer
{
    public static function clean(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value) ?? trim($value));
    }

    /**
     * Chave de comparação: ignora caixa, acentos, espaços extras e variantes de traço.
     */
    public static function key(string $value): string
    {
        $value = self::clean($value);
        $value = preg_replace('/[\x{2010}-\x{2015}\x{2212}]/u', '-', $value) ?? $value;
        $value = preg_replace('/\s*-\s*/u', '-', $value) ?? $value;

        return Str::of($value)->ascii()->lower()->squish()->toString();
    }
}
