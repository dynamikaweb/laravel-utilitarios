<?php

namespace DynamikaSolucoesWeb\Utilitarios\Calendario;

use Illuminate\Support\Carbon;

class FeriadosNacionais
{
    /** @return array<string, string> */
    public static function do(int $ano): array
    {
        $pascoa = self::pascoa($ano);

        return [
            "{$ano}-01-01" => 'Confraternização Universal',
            $pascoa->copy()->subDays(2)->toDateString() => 'Sexta-feira Santa',
            "{$ano}-04-21" => 'Tiradentes',
            "{$ano}-05-01" => 'Dia do Trabalho',
            "{$ano}-09-07" => 'Independência do Brasil',
            "{$ano}-10-12" => 'Nossa Senhora Aparecida',
            "{$ano}-11-02" => 'Finados',
            "{$ano}-11-15" => 'Proclamação da República',
            ...($ano >= 2024 ? ["{$ano}-11-20" => 'Consciência Negra'] : []),
            "{$ano}-12-25" => 'Natal',
        ];
    }

    private static function pascoa(int $ano): Carbon
    {
        $a = $ano % 19;
        $b = intdiv($ano, 100);
        $c = $ano % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($ano, $mes, $dia)->startOfDay();
    }
}
