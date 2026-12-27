<?php

namespace DynamikaSolucoesWeb\Utilitarios\Texto;

class CelulaDePlanilha
{
    public static function segura(mixed $valor): string
    {
        $texto = (string) $valor;

        if ($texto === '' || is_numeric($texto)) {
            return $texto;
        }

        return in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $texto : $texto;
    }
}
