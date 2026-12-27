<?php

namespace DynamikaSolucoesWeb\Utilitarios\Regras;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class LinkSeguro implements ValidationRule
{
    private const ESQUEMAS = ['http', 'https', 'mailto', 'tel'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (! self::seguro($value)) {
            $fail('O campo :attribute deve ser um endereço http(s), mailto, tel ou relativo ao site.');
        }
    }

    public static function seguro(string $link): bool
    {
        $normalizado = preg_replace('/[\x00-\x20\x7F]+/', '', html_entity_decode($link, ENT_QUOTES | ENT_HTML5));

        if (! preg_match('/^([a-z][a-z0-9+.-]*):/i', $normalizado, $m)) {
            return true;
        }

        return in_array(strtolower($m[1]), self::ESQUEMAS, true);
    }
}
