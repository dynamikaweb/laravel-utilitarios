<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests\Lgpd;

use DynamikaSolucoesWeb\Utilitarios\Lgpd\DocumentosPessoais;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocumentosPessoaisTest extends TestCase
{
    public static function textos(): array
    {
        return [
            'cpf pontuado sem rótulo' => ['<p>Maria, 123.456.789-09, nomeada</p>', '<p>Maria, ***.456.789-**, nomeada</p>'],
            'cpf sem pontuação com rótulo em outra tag' => ['<p><strong>CPF nº:</strong> 12345678909</p>', '<p><strong>CPF nº:</strong> ***456789**</p>'],
            'número dividido entre tags' => ['<p>CPF 123.<b>456.789</b>-09</p>', '<p>CPF ***.<b>456.789</b>-**</p>'],
            'rg com rótulo' => ['<p>RG nº 12.345.678-9 SSP/SC</p>', '<p>RG nº **.***.*78-9 SSP/SC</p>'],
            'rg e cpf juntos' => ['<p>RG 1234567 e CPF 123.456.789-09</p>', '<p>RG ****567 e CPF ***.456.789-**</p>'],
            'rótulo de rg antes do cpf' => ['<p>RG e CPF 123.456.789-09</p>', '<p>RG e CPF ***.456.789-**</p>'],
            'coluna da tabela' => [
                '<table><tr><th>Nome</th><th>CPF</th><th>Matrícula</th></tr><tr><td>José</td><td>12345678909</td><td>98765432100</td></tr></table>',
                '<table><tr><th>Nome</th><th>CPF</th><th>Matrícula</th></tr><tr><td>José</td><td>***456789**</td><td>98765432100</td></tr></table>',
            ],
            'coluna com título mesclado acima' => [
                '<table><tr><td colspan="2">Convocados</td></tr><tr><td>Nome</td><td>RG</td></tr><tr><td>Ana</td><td>4567890</td></tr></table>',
                '<table><tr><td colspan="2">Convocados</td></tr><tr><td>Nome</td><td>RG</td></tr><tr><td>Ana</td><td>****890</td></tr></table>',
            ],
            'rótulo na célula ao lado' => ['<table><tr><td>CPF</td><td>12345678909</td></tr></table>', '<table><tr><td>CPF</td><td>***456789**</td></tr></table>'],
        ];
    }

    #[DataProvider('textos')]
    public function test_acha_e_mascara(string $html, string $esperado): void
    {
        $this->assertNotEmpty(DocumentosPessoais::noHtml($html));
        $mascarado = DocumentosPessoais::mascararHtml($html);
        $this->assertSame($esperado, preg_replace('/\n/', '', $mascarado));
        $this->assertSame([], DocumentosPessoais::noHtml($mascarado), 'mascarado não avisa de novo');
    }

    public static function semDocumento(): array
    {
        return [
            'cnpj' => ['<p>CNPJ 12.345.678/0001-90</p>'],
            'cnpj com o rótulo cpf' => ['<p>CPF/CNPJ 12.345.678/0001-90</p>'],
            'telefone' => ['<p>Fone (49) 99123-4567 ou 49991234567</p>'],
            'processo' => ['<p>Processo 1234567-89.2026.8.24.0001</p>'],
            'valor' => ['<p>R$ 123.456.789,09</p>'],
            'já mascarado' => ['<p>CPF ***.456.789-**</p>'],
            'órgão não é rg' => ['<p>Órgão 1234567</p>'],
        ];
    }

    #[DataProvider('semDocumento')]
    public function test_nao_confunde(string $html): void
    {
        $this->assertSame([], DocumentosPessoais::noHtml($html));
        $this->assertSame($html, DocumentosPessoais::mascararHtml($html));
    }

    public function test_texto_puro_e_trecho(): void
    {
        $this->assertSame([['tipo' => 'CPF', 'trecho' => 'Nomeia Ana, CPF 123.456.789-09, para o cargo de']], DocumentosPessoais::noTexto('Nomeia Ana, CPF 123.456.789-09, para o cargo de'));
        $this->assertSame('CPF ***.456.789-**', DocumentosPessoais::mascararTexto('CPF 123.456.789-09'));
        $this->assertNull(DocumentosPessoais::mascararTexto(null));
    }
}
