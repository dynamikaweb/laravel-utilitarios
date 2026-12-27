<?php

namespace DynamikaSolucoesWeb\Utilitarios\Texto;

final class NomeNoEmail
{
    private const MAXIMO = 30;

    public static function curto(?string $nome, string $padrao): string
    {
        $primeiro = strtok(trim((string) $nome), " \t\n\r,;") ?: '';

        if (preg_match('~[./:@\\\\]~', $primeiro)) {
            return $padrao;
        }

        $limpo = mb_substr(preg_replace("/[^\\p{L}'\\-]/u", '', $primeiro), 0, self::MAXIMO);

        return $limpo !== '' ? $limpo : $padrao;
    }
}
