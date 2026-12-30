<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests\Lgpd;

use DynamikaSolucoesWeb\Utilitarios\Lgpd\DadosSensiveis;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DadosSensiveisTest extends TestCase
{
    public static function expoem(): array
    {
        return [
            ['saude', 'Afastar a servidora Ana Souza, CID F32.1, por trinta dias'],
            ['saude', 'conforme CID-10: M54'],
            ['saude', 'servidor diagnosticado com neoplasia maligna'],
            ['saude', 'Relação das pessoas com fibromialgia beneficiadas'],
            ['saude', 'portadora de anemia falciforme'],
            ['saude', 'fornecimento de medicamento ao paciente José da Silva'],
            ['saude', 'fornecimento de medicamento à PACIENTE MARIA SOUZA'],
            ['saude', 'Conceder licença para tratamento de saúde a Pedro Lima'],
            ['saude', 'Aposentar por incapacidade permanente a servidora Ana Souza'],
            ['menor', 'pensão por morte ao menor João Pedro Souza'],
            ['menor', 'em favor da menor J. P. S., nascida em Lages'],
            ['menor', 'a criança Ana Clara Souza, representada por sua mãe'],
            ['menor', 'vaga na creche para o aluno Lucas Lima'],
            ['menor', 'Lucas Lima, nascido em 12/03/2015'],
            ['menor', 'Lucas Lima, nascido em 1º de março de 2015'],
            ['menor', 'data de nascimento: 05.08.2019'],
            ['endereco', 'Ana Souza, brasileira, residente e domiciliada na Rua das Flores, nº 10'],
            ['endereco', 'morador da Avenida Brasil, 200'],
        ];
    }

    public static function comuns(): array
    {
        return [
            ['Pregão eletrônico do tipo menor preço por item'],
            ['Julgamento pelo Menor Preço Global e O MENOR VALOR TOTAL'],
            ['Eleição do Conselho Municipal dos Direitos da Criança e do Adolescente'],
            ['Semana de prevenção ao câncer e campanha de combate à tuberculose'],
            ['Aquisição de testes de HIV e de material de diagnóstico'],
            ['O candidato com deficiência deve apresentar laudo médico'],
            ['Transporte de pacientes e atendimento ao paciente no Hospital'],
            ['Benefício aos moradores residentes no Município'],
            ['Processo seletivo para médico residente'],
            ['Obra na Rua das Flores, bairro Centro'],
            ['Empresa com sede na Rua das Flores, neste ato representada por seu representante legal'],
            ['Ana Souza, nascida em 12/03/1980'],
            ['Vagas para Menor Aprendiz Municipal'],
        ];
    }

    #[DataProvider('expoem')]
    public function test_acha(string $tipo, string $texto): void
    {
        $achados = DadosSensiveis::noTexto($texto, new DateTimeImmutable('2026-12-24'));
        $this->assertContains($tipo, array_column($achados, 'tipo'));
    }

    #[DataProvider('comuns')]
    public function test_nao_acusa_o_uso_comum(string $texto): void
    {
        $this->assertSame([], DadosSensiveis::noTexto($texto, new DateTimeImmutable('2026-12-24')));
    }

    public function test_html_junta_a_frase_e_separa_os_paragrafos(): void
    {
        $hoje = new DateTimeImmutable('2026-12-24');
        $this->assertSame('endereco', DadosSensiveis::noHtml('<p>residente na <b>Rua</b>&nbsp;das Flores</p>', $hoje)[0]['tipo']);
        $this->assertSame([], DadosSensiveis::noHtml('<p>Hospital do paciente</p><p>Ana Souza</p>', $hoje));
    }

    public function test_trechos_vizinhos_do_mesmo_tipo_viram_um_so(): void
    {
        $perto = DadosSensiveis::noTexto('Licença para tratamento de saúde à servidora Ana, CID M54.5', new DateTimeImmutable('2026-12-24'));
        $this->assertSame(['Licença para tratamento de saúde à servidora Ana, CID M54.5'], array_column($perto, 'trecho'));
        $longe = DadosSensiveis::noTexto('CID M54.5 ' . str_repeat('texto comum ', 20) . 'CID F32', new DateTimeImmutable('2026-12-24'));
        $this->assertCount(2, $longe);
    }

    public function test_texto_grande_nao_pesa(): void
    {
        $texto = str_repeat('Licença do servidor residente e domiciliado, conforme guarda da criança e o CID da lista de menor preço ', 20000);
        $inicio = hrtime(true);
        DadosSensiveis::noTexto($texto, new DateTimeImmutable('2026-12-24'));
        $this->assertSame(PREG_NO_ERROR, preg_last_error());
        $this->assertLessThan(3, (hrtime(true) - $inicio) / 1e9);
    }
}
