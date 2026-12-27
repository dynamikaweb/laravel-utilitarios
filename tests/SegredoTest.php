<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Casts\Segredo;
use DynamikaSolucoesWeb\Utilitarios\Tests\Fixtures\Registro;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;

class SegredoTest extends TestCase
{
    private function trocarChave(): void
    {
        Crypt::swap(new Encrypter(str_repeat('z', 32), 'aes-256-cbc'));
    }

    public function test_grava_cifrado_e_le_aberto(): void
    {
        $registro = new Registro(['segredo' => 'senha do e-mail']);

        $this->assertSame('senha do e-mail', $registro->segredo);
        $this->assertStringNotContainsString('senha', $registro->getAttributes()['segredo']);
        $this->assertNull((new Registro(['segredo' => null]))->segredo);
    }

    public function test_com_outra_chave_le_vazio_e_acusa_o_campo(): void
    {
        $registro = (new Registro(['segredo' => 'x']))->syncOriginal();
        $this->assertFalse(Segredo::ilegivel($registro, 'segredo'));

        $this->trocarChave();

        $this->assertNull($registro->segredo);
        $this->assertTrue(Segredo::ilegivel($registro, 'segredo'));
        $this->assertFalse(Segredo::ilegivel(new Registro, 'segredo'));
    }

    public function test_mesmo_valor_gravado_de_novo_nao_conta_como_mudanca(): void
    {
        $registro = (new Registro(['segredo' => 'x']))->syncOriginal();

        $registro->segredo = 'x';
        $this->assertFalse($registro->isDirty('segredo'));

        $registro->segredo = 'y';
        $this->assertTrue($registro->isDirty('segredo'));
    }
}
