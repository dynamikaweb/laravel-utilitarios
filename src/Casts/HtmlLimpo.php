<?php

namespace DynamikaSolucoesWeb\Utilitarios\Casts;

use DynamikaSolucoesWeb\Utilitarios\Html\LimpadorHtml;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class HtmlLimpo implements CastsAttributes
{
    /** @param  class-string<LimpadorHtml>  $limpador */
    public function __construct(private string $limpador = LimpadorHtml::class)
    {
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return is_string($value) ? app($this->limpador)->limpar($value) : $value;
    }
}
