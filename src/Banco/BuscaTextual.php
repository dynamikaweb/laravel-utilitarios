<?php

namespace DynamikaSolucoesWeb\Utilitarios\Banco;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait BuscaTextual
{
    private const BUSCA_DE = 'áéíóúàèìòùãõâêîôäëïöüçñÁÉÍÓÚÀÈÌÒÙÃÕÂÊÎÔÄËÏÖÜÇÑ';
    private const BUSCA_PARA = 'aeiouaeiouaoaeioaeioucnAEIOUAEIOUAOAEIOAEIOUCN';

    public function scopeBuscar(Builder $query, mixed $value, string|array $attributes): Builder
    {
        $palavras = static::palavrasBusca($value);

        if ($palavras === []) {
            return $query;
        }

        $expressao = static::expressaoBusca((array) $attributes);

        return $query->where(function (Builder $q) use ($palavras, $expressao) {
            foreach ($palavras as $palavra) {
                $q->whereRaw("{$expressao} LIKE ?", ["%{$palavra}%"]);
            }
        });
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

        return "REGEXP_REPLACE(TRANSLATE(LOWER({$concat}), '" . self::BUSCA_DE . "', '" . self::BUSCA_PARA . "'), '[^a-z0-9]+', '', 'g')";
    }
}
