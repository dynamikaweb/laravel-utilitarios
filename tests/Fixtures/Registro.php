<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests\Fixtures;

use DynamikaSolucoesWeb\Utilitarios\Banco\BuscaTextual;
use DynamikaSolucoesWeb\Utilitarios\Casts\DataBrasileira;
use DynamikaSolucoesWeb\Utilitarios\Casts\DataHoraBrasileira;
use DynamikaSolucoesWeb\Utilitarios\Casts\HoraBrasileira;
use DynamikaSolucoesWeb\Utilitarios\Casts\HtmlLimpo;
use DynamikaSolucoesWeb\Utilitarios\Casts\Segredo;
use Illuminate\Database\Eloquent\Model;

class Registro extends Model
{
    use BuscaTextual;

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = [
        'data' => DataBrasileira::class,
        'data_hora' => DataHoraBrasileira::class,
        'hora' => HoraBrasileira::class,
        'texto' => HtmlLimpo::class,
        'resumo' => HtmlLimpo::class . ':' . LimpadorSemImagem::class,
        'segredo' => Segredo::class,
    ];
}
