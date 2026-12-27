<?php

namespace DynamikaSolucoesWeb\Utilitarios\Banco;

use Illuminate\Support\Facades\DB;

class Sql
{
    public static function ano(string $coluna): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%Y', {$coluna}) AS INTEGER)",
            'mysql', 'mariadb' => "YEAR({$coluna})",
            default => "EXTRACT(YEAR FROM {$coluna})::integer",
        };
    }

    public static function mesAno(string $coluna): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%m/%Y', {$coluna})",
            'mysql', 'mariadb' => "DATE_FORMAT({$coluna}, '%m/%Y')",
            default => "TO_CHAR({$coluna}, 'MM/YYYY')",
        };
    }

    public static function anoMes(string $coluna): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$coluna})",
            'mysql', 'mariadb' => "DATE_FORMAT({$coluna}, '%Y-%m')",
            default => "TO_CHAR({$coluna}, 'YYYY-MM')",
        };
    }

    public static function sqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }
}
