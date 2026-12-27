<?php

namespace DynamikaSolucoesWeb\Utilitarios\Texto;

class FinalDoCelular
{
    public static function de(string $telefone): string
    {
        return substr((string) preg_replace('/\D/', '', $telefone), -4);
    }
}
