<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Calendario\FeriadosNacionais;
use PHPUnit\Framework\Attributes\TestWith;

class FeriadosNacionaisTest extends TestCase
{
    #[TestWith([2024, '2024-03-29'])]
    #[TestWith([2025, '2025-04-18'])]
    #[TestWith([2026, '2026-04-03'])]
    #[TestWith([2027, '2027-03-26'])]
    #[TestWith([2038, '2038-04-23'])]
    public function test_sexta_feira_santa_acompanha_a_pascoa(int $ano, string $data): void
    {
        $this->assertSame('Sexta-feira Santa', FeriadosNacionais::do($ano)[$data]);
    }

    public function test_consciencia_negra_e_nacional_a_partir_de_2024(): void
    {
        $this->assertCount(9, FeriadosNacionais::do(2023));
        $this->assertCount(10, FeriadosNacionais::do(2024));
        $this->assertArrayHasKey('2024-11-20', FeriadosNacionais::do(2024));
    }
}
