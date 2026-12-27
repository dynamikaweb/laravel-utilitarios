<?php

namespace DynamikaSolucoesWeb\Utilitarios\Banco;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;

class ColunaDeBusca
{
    public const NOME = 'texto_busca';

    /** @param  list<string>  $colunas */
    public static function criar(Blueprint $tabela, array $colunas, string $nome = self::NOME): void
    {
        $busca = new class extends Model
        {
            use BuscaTextual;
        };

        $tabela->text($nome)->nullable()->storedAs($busca::expressaoBusca($colunas));
    }
}