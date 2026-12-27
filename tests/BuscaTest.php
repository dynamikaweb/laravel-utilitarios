<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Banco\ColunaDeBusca;
use DynamikaSolucoesWeb\Utilitarios\Banco\Sql;
use DynamikaSolucoesWeb\Utilitarios\Tests\Fixtures\Registro;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;

class BuscaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('registros', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome')->nullable();
            $tabela->string('cidade')->nullable();
            $tabela->date('data')->nullable();
            ColunaDeBusca::criar($tabela, ['nome', 'cidade']);
        });
    }

    private function achados(mixed $busca): array
    {
        return Registro::query()->buscar($busca, ['nome', 'cidade'])->orderBy('id')->pluck('nome')->all();
    }

    public function test_acha_por_palavras_em_qualquer_ordem_e_coluna(): void
    {
        Registro::insert([['nome' => 'Maria da Silva', 'cidade' => 'Erechim'], ['nome' => 'Jose Silva', 'cidade' => null]]);

        $this->assertSame(['Maria da Silva'], $this->achados('SILVA maria'));
        $this->assertSame(['Maria da Silva'], $this->achados('silva erechim'));
        $this->assertSame(['Jose Silva'], $this->achados('José'));
        $this->assertSame([], $this->achados("silva' OR 1=1 --"));
    }

    #[TestWith([''])]
    #[TestWith([null])]
    #[TestWith(['   '])]
    #[TestWith(['%%%'])]
    #[TestWith([['lista']])]
    public function test_busca_sem_palavra_traz_tudo(mixed $busca): void
    {
        Registro::insert([['nome' => 'A'], ['nome' => 'B']]);

        $this->assertSame(['A', 'B'], $this->achados($busca));
    }

    public function test_palavras_perdem_acento_repetem_uma_vez_e_param_na_oitava(): void
    {
        $this->assertSame(['acao', 'joao'], Registro::palavrasBusca('Ação  JOÃO ação'));
        $this->assertCount(8, Registro::palavrasBusca('a b c d e f g h i j'));
    }

    public function test_no_postgresql_a_expressao_e_calculada_uma_vez_por_linha(): void
    {
        config(['database.default' => 'pgsql']);
        $consulta = Registro::query()->buscar('a b c', ['nome', 'cidade']);

        $this->assertSame(1, substr_count($consulta->toSql(), 'REGEXP_REPLACE'));
        $this->assertStringContainsString("LOWER(NORMALIZE(COALESCE(CAST(nome AS TEXT), '') || ' ' || COALESCE(CAST(cidade AS TEXT), ''), NFKD))", $consulta->toSql());
        $this->assertStringContainsString('LIKE ALL (ARRAY[?, ?, ?])', $consulta->toSql());
        $this->assertSame(['%a%', '%b%', '%c%'], $consulta->getBindings());
    }

    public function test_coluna_de_busca_acompanha_o_registro_e_acha_o_mesmo_que_a_expressao(): void
    {
        $registro = Registro::create(['nome' => 'Maria da Silva', 'cidade' => 'Erechim']);
        Registro::create(['nome' => 'Jose Silva', 'cidade' => null]);
        $achados = fn (mixed $busca) => Registro::query()->buscar($busca)->orderBy('id')->pluck('nome')->all();

        foreach (['SILVA maria', 'silva erechim', 'José', 'nada', ''] as $busca) {
            $this->assertSame($this->achados($busca), $achados($busca), $busca);
        }

        $registro->update(['nome' => 'Ana']);
        $this->assertSame(['Ana'], $achados('ana erechim'));
        $this->assertSame([], $achados('maria'));
    }

    public function test_copia_do_registro_nao_leva_a_coluna_de_busca(): void
    {
        $copia = Registro::find(Registro::create(['nome' => 'Ana'])->id)->replicate();

        $this->assertTrue($copia->save());
        $this->assertSame(2, Registro::query()->buscar('ana')->count());
    }

    public function test_no_postgresql_a_coluna_de_busca_leva_o_nome_da_tabela(): void
    {
        config(['database.default' => 'pgsql']);

        $this->assertStringContainsString('(registros.texto_busca LIKE ALL (ARRAY[?, ?]))', Registro::query()->buscar('a b')->toSql());
    }

    #[TestWith(['pgsql', 'EXTRACT(YEAR FROM data)::integer', "TO_CHAR(data, 'MM/YYYY')", "TO_CHAR(data, 'YYYY-MM')"])]
    #[TestWith(['mysql', 'YEAR(data)', "DATE_FORMAT(data, '%m/%Y')", "DATE_FORMAT(data, '%Y-%m')"])]
    public function test_ano_e_mes_no_dialeto_do_banco(string $banco, string $ano, string $mesAno, string $anoMes): void
    {
        config(['database.default' => $banco]);

        $this->assertSame([$ano, $mesAno, $anoMes, false], [Sql::ano('data'), Sql::mesAno('data'), Sql::anoMes('data'), Sql::sqlite()]);
    }

    public function test_ano_e_mes_consultados_no_sqlite(): void
    {
        Registro::insert(['nome' => 'A', 'data' => '2026-03-09']);
        $linha = DB::table('registros')->selectRaw(Sql::ano('data') . ' ano, ' . Sql::mesAno('data') . ' mes_ano, ' . Sql::anoMes('data') . ' ano_mes')->first();

        $this->assertEquals([2026, '03/2026', '2026-03'], [$linha->ano, $linha->mes_ano, $linha->ano_mes]);
        $this->assertTrue(Sql::sqlite());
    }
}
