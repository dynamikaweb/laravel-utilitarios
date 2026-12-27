<?php

namespace DynamikaSolucoesWeb\Utilitarios\Banco;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait BuscaTextual
{
    public function scopeBuscar(Builder $query, mixed $value, string|array $attributes): Builder
    {
        $palavras = static::palavrasBusca($value);

        if ($palavras === []) {
            return $query;
        }

        $expressao = static::expressaoBusca((array) $attributes);

        return $query->whereRaw('(' . static::contemPalavras($expressao, $palavras) . ')', array_map(fn ($palavra) => "%{$palavra}%", $palavras));
    }

    /** @param  list<string>  $palavras */
    public static function contemPalavras(string $expressao, array $palavras): string
    {
        if (Sql::sqlite()) {
            return implode(' AND ', array_fill(0, count($palavras), "{$expressao} LIKE ?"));
        }

        return "{$expressao} LIKE ALL (ARRAY[" . implode(', ', array_fill(0, count($palavras), '?')) . '])';
    }

    /** @return list<string> */
    public static function palavrasBusca(mixed $value): array
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return [];
        }

        return collect(preg_split('/\s+/', trim((string) $value)))
            ->map(fn ($palavra) => Str::slug($palavra, ''))
            ->filter(fn ($palavra) => $palavra !== '')
            ->unique()
            ->take(8)
            ->values()
            ->all();
    }

    /** @param  list<string>  $colunas */
    public static function expressaoBusca(array $colunas): string
    {
        if (Sql::sqlite()) {
            return "REPLACE(LOWER(" . implode(" || ' ' || ", array_map(fn ($c) => "COALESCE({$c}, '')", $colunas)) . "), ' ', '')";
        }

        $concat = 'CONCAT_WS(\' \', ' . implode(', ', $colunas) . ')';

        return "REGEXP_REPLACE(LOWER(NORMALIZE({$concat}, NFD)), '[^a-z0-9]+', '', 'g')";
    }
}
