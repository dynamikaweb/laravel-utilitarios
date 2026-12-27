<?php

namespace DynamikaSolucoesWeb\Utilitarios\Localidades;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Municipios
{
    private const ARQUIVO = __DIR__ . '/../../dados/municipios.json';

    /** @var array<string, list<array{string, float, float}>>|null */
    private ?array $porUf = null;

    /** @return list<string> */
    public function daUf(UnidadeFederativa $uf): array
    {
        $nomes = array_column($this->lista()[$uf->value], 0);
        usort($nomes, fn (string $a, string $b) => Str::ascii($a) <=> Str::ascii($b));

        return $nomes;
    }

    public function nomeOficial(string $nome, UnidadeFederativa $uf): ?string
    {
        $procurado = Str::slug($nome);

        return Arr::first($this->daUf($uf), fn (string $oficial) => Str::slug($oficial) === $procurado);
    }

    public function existe(string $nome, UnidadeFederativa $uf): bool
    {
        return $this->nomeOficial($nome, $uf) !== null;
    }

    /** @return array<string, list<array{string, float, float}>> */
    private function lista(): array
    {
        return $this->porUf ??= json_decode((string) file_get_contents(self::ARQUIVO), true, flags: JSON_THROW_ON_ERROR);
    }
}