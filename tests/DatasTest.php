<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use Carbon\Carbon;
use DateTimeImmutable;
use DynamikaSolucoesWeb\Utilitarios\Tests\Fixtures\Registro;
use PHPUnit\Framework\Attributes\TestWith;

class DatasTest extends TestCase
{
    private function gravado(string $campo, mixed $valor): mixed
    {
        return (new Registro([$campo => $valor]))->getAttributes()[$campo];
    }

    #[TestWith(['data', '15/01/2026', '2026-01-15'])]
    #[TestWith(['data', '2026-01-15', '2026-01-15'])]
    #[TestWith(['data', '2026-01-15 10:30:00', '2026-01-15'])]
    #[TestWith(['data_hora', '15/01/2026 14:45', '2026-01-15 14:45:00'])]
    #[TestWith(['data_hora', '15/01/2026', '2026-01-15 00:00:00'])]
    #[TestWith(['data_hora', '2026-01-15 08:00:00', '2026-01-15 08:00:00'])]
    #[TestWith(['hora', '08:30', '08:30:00'])]
    #[TestWith(['hora', '08:30:00', '08:30:00'])]
    public function test_grava_no_formato_do_banco(string $campo, string $digitado, string $esperado): void
    {
        $this->assertSame($esperado, $this->gravado($campo, $digitado));
    }

    #[TestWith(['data', '2026-01-15'])]
    #[TestWith(['data_hora', '2026-01-15 14:45:10'])]
    #[TestWith(['hora', '14:45:10'])]
    public function test_aceita_objeto_de_data(string $campo, string $esperado): void
    {
        $this->assertSame($esperado, $this->gravado($campo, new DateTimeImmutable('2026-01-15 14:45:10')));
        $this->assertSame($esperado, $this->gravado($campo, Carbon::parse('2026-01-15 14:45:10')));
    }

    #[TestWith(['data'])]
    #[TestWith(['data_hora'])]
    #[TestWith(['hora'])]
    public function test_vazio_vira_nulo(string $campo): void
    {
        $this->assertNull($this->gravado($campo, ''));
        $this->assertNull($this->gravado($campo, null));
        $this->assertNull((new Registro([$campo => null]))->$campo);
    }

    public function test_le_data_como_carbon_e_hora_como_texto(): void
    {
        $registro = new Registro(['data' => '15/01/2026', 'data_hora' => '15/01/2026 14:45', 'hora' => '08:30:00']);

        $this->assertSame('15/01/2026', $registro->data->format('d/m/Y'));
        $this->assertSame('15/01/2026 14:45', $registro->data_hora->format('d/m/Y H:i'));
        $this->assertSame('08:30', $registro->hora);
    }
}
