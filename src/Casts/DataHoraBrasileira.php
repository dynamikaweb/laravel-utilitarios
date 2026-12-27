<?php

namespace DynamikaSolucoesWeb\Utilitarios\Casts;

use Carbon\Carbon;
use DateTimeInterface;
use Exception;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class DataHoraBrasileira implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value ? Carbon::parse($value) : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        foreach (['d/m/Y H:i', '!d/m/Y'] as $formato) {
            try {
                return Carbon::createFromFormat($formato, $value)->format('Y-m-d H:i:s');
            } catch (Exception) {
                continue;
            }
        }

        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }
}
