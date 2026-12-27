<?php

namespace DynamikaSolucoesWeb\Utilitarios\Texto;

use Illuminate\Support\Str;

class EmailMascarado
{
    public static function de(string $email): string
    {
        [$usuario, $dominio] = array_pad(explode('@', $email, 2), 2, '');

        return Str::substr($usuario, 0, 2) . str_repeat('*', max(3, Str::length($usuario) - 2)) . '@' . $dominio;
    }

    public static function noTexto(string $texto): string
    {
        return (string) preg_replace_callback('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', fn (array $achado) => self::de($achado[0]), $texto);
    }
}
