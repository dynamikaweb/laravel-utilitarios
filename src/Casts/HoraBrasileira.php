<?php

namespace DynamikaSolucoesWeb\Utilitarios\Casts;

use Carbon\Carbon;
use DateTimeInterface;
use Exception;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class HoraBrasileira implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value ? Carbon::parse($value)->format('H:i') : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }

        try {
            return Carbon::createFromFormat('H:i', $value)->format('H:i:s');
        } catch (Exception) {
            return $value;
        }
    }
}
