<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Localidades\Municipios;
use DynamikaSolucoesWeb\Utilitarios\Localidades\UnidadeFederativa;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;

class LocalidadesTest extends TestCase
{
    public function test_lista_de_estados(): void
    {
        $this->assertCount(27, UnidadeFederativa::list());
        $this->assertSame('Rio Grande do Sul', UnidadeFederativa::list()['RS']);
    }

    public function test_todo_estado_tem_municipios_sem_nome_repetido(): void
    {
        $municipios = new Municipios;
        $total = 0;

        foreach (UnidadeFederativa::cases() as $uf) {
            $nomes = $municipios->daUf($uf);
            $total += count($nomes);
            $this->assertSame($nomes, array_values(array_unique($nomes)), $uf->value);
            $this->assertCount(count($nomes), array_unique(array_map(Str::slug(...), $nomes)), $uf->value);
        }

        $this->assertSame(5571, $total);
        $this->assertSame(['Brasília'], $municipios->daUf(UnidadeFederativa::DF));
    }

    public function test_municipios_em_ordem_alfabetica_sem_separar_os_acentuados(): void
    {
        $doAcre = (new Municipios)->daUf(UnidadeFederativa::AC);

        $this->assertSame(['Jordão', 'Mâncio Lima', 'Manoel Urbano', 'Marechal Thaumaturgo'], array_slice($doAcre, array_search('Jordão', $doAcre), 4));
        $this->assertSame('Xapuri', end($doAcre));
    }

    #[TestWith(['erechim', 'Erechim'])]
    #[TestWith(['  SAO JOSE DO OURO ', 'São José do Ouro'])]
    #[TestWith(['Florianópolis', null])]
    #[TestWith(['', null])]
    public function test_nome_digitado_vira_o_nome_oficial_da_uf(string $digitado, ?string $oficial): void
    {
        $municipios = new Municipios;

        $this->assertSame($oficial, $municipios->nomeOficial($digitado, UnidadeFederativa::RS));
        $this->assertSame($oficial !== null, $municipios->existe($digitado, UnidadeFederativa::RS));
    }

    public function test_coordenadas_ficam_dentro_do_brasil(): void
    {
        $arquivo = json_decode(file_get_contents(__DIR__ . '/../dados/municipios.json'), true);

        $this->assertEqualsCanonicalizing(array_keys(UnidadeFederativa::list()), array_keys($arquivo));
        foreach (array_merge(...array_values($arquivo)) as [$nome, $latitude, $longitude]) {
            $this->assertTrue($latitude > -34 && $latitude < 5.3 && $longitude > -74 && $longitude < -32, $nome);
        }
    }
}
