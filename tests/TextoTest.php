<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Texto\Celular;
use DynamikaSolucoesWeb\Utilitarios\Texto\CelulaDePlanilha;
use DynamikaSolucoesWeb\Utilitarios\Texto\EmailMascarado;
use DynamikaSolucoesWeb\Utilitarios\Texto\FinalDoCelular;
use DynamikaSolucoesWeb\Utilitarios\Texto\NomeNoEmail;
use DynamikaSolucoesWeb\Utilitarios\Texto\Preposicao;
use PHPUnit\Framework\Attributes\TestWith;

class TextoTest extends TestCase
{
    #[TestWith(['(54) 99999-1234', true])]
    #[TestWith(['+55 54 99999-1234', true])]
    #[TestWith(['5433331234', true])]
    #[TestWith(['99999-1234', false])]
    #[TestWith(['(05) 99999-1234', false])]
    #[TestWith(['', false])]
    #[TestWith([null, false])]
    public function test_celular_com_ddd(?string $telefone, bool $valido): void
    {
        $this->assertSame($valido, Celular::valido($telefone));
    }

    public function test_so_o_final_do_celular_aparece(): void
    {
        $this->assertSame('1234', FinalDoCelular::de('(54) 99999-1234'));
    }

    public function test_email_mascarado_sozinho_ou_no_meio_do_texto(): void
    {
        $this->assertSame('ma*********@exemplo.gov.br', EmailMascarado::de('maria.silva@exemplo.gov.br'));
        $this->assertSame('a***@x.teste', EmailMascarado::de('a@x.teste'));
        $this->assertSame('Recusado: jo***@x.teste, tente depois', EmailMascarado::noTexto('Recusado: joao@x.teste, tente depois'));
    }

    #[TestWith(['Maria da Silva', 'Maria'])]
    #[TestWith(["  D'Ávila Souza", "D'Ávila"])]
    #[TestWith(['http://golpe.teste clique', 'cidadão'])]
    #[TestWith(['golpe.teste', 'cidadão'])]
    #[TestWith(['123', 'cidadão'])]
    #[TestWith([null, 'cidadão'])]
    public function test_nome_no_email_nao_leva_endereco(?string $nome, string $esperado): void
    {
        $this->assertSame($esperado, NomeNoEmail::curto($nome, 'cidadão'));
    }

    #[TestWith(['Prefeitura de Erechim', 'da Prefeitura de Erechim'])]
    #[TestWith(['Câmara Municipal', 'da Câmara Municipal'])]
    #[TestWith([' Governo do Estado ', 'do Governo do Estado'])]
    #[TestWith(['SAMAE', 'de SAMAE'])]
    public function test_preposicao_pela_primeira_palavra(string $nome, string $esperado): void
    {
        $this->assertSame($esperado, Preposicao::de($nome));
    }

    public function test_celula_que_vira_formula_ganha_apostrofo_e_numero_fica(): void
    {
        foreach (['=1+1', '+1+1', '-2+3', '@SUM(A1)', "\t=1", "\r=1"] as $formula) {
            $this->assertSame("'" . $formula, CelulaDePlanilha::segura($formula));
        }
        foreach (['Obras', '12', '-5', '3.5', '', 'a=b'] as $normal) {
            $this->assertSame($normal, CelulaDePlanilha::segura($normal));
        }
        $this->assertSame('-7', CelulaDePlanilha::segura(-7));
    }
}
