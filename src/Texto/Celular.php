<?php

namespace DynamikaSolucoesWeb\Utilitarios\Texto;

class Celular
{
    public static function valido(?string $telefone): bool
    {
        $n = preg_replace('/\D/', '', (string) $telefone);

        if (str_starts_with($n, '55') && in_array(strlen($n), [12, 13], true)) {
            $n = substr($n, 2);
        }

        return in_array(strlen($n), [10, 11], true) && (int) substr($n, 0, 2) >= 11;
    }
}
