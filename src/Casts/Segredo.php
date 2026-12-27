<?php

namespace DynamikaSolucoesWeb\Utilitarios\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Segredo implements CastsAttributes, ComparesCastableAttributes
{
    public static function ilegivel(Model $model, string $campo): bool
    {
        return filled($model->getRawOriginal($campo)) && self::abrir($model->getRawOriginal($campo)) === null;
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::abrir($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Crypt::encryptString((string) $value);
    }

    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        $primeiro = self::abrir($firstValue);

        return $primeiro !== null && ! Crypt::getPreviousKeys() && $primeiro === self::abrir($secondValue);
    }

    private static function abrir(?string $cifrado): ?string
    {
        try {
            return $cifrado === null ? null : Crypt::decryptString($cifrado);
        } catch (DecryptException) {
            return null;
        }
    }
}
