<?php

namespace DynamikaSolucoesWeb\Utilitarios\Texto;

use Illuminate\Support\Str;

final class Preposicao
{
    private const FEMININOS = [
        'prefeitura', 'camara', 'assembleia', 'secretaria', 'autarquia', 'fundacao', 'agencia', 'universidade',
        'empresa', 'companhia', 'procuradoria', 'defensoria', 'controladoria', 'ouvidoria', 'superintendencia',
        'coordenadoria', 'diretoria', 'comissao', 'junta', 'policia', 'guarda', 'autoridade', 'caixa', 'escola',
        'faculdade', 'associacao', 'cooperativa', 'sociedade', 'administracao',
    ];

    private const MASCULINOS = [
        'governo', 'municipio', 'instituto', 'consorcio', 'departamento', 'servico', 'tribunal', 'ministerio',
        'conselho', 'hospital', 'estado', 'poder', 'fundo', 'centro', 'distrito', 'gabinete', 'banco', 'colegio',
        'sindicato', 'comando', 'orgao', 'parlamento', 'senado', 'legislativo', 'executivo',
    ];

    public static function de(string $nome): string
    {
        $nome = trim($nome);
        $primeira = Str::lower(Str::ascii(Str::before($nome, ' ')));

        return match (true) {
            in_array($primeira, self::FEMININOS, true) => "da {$nome}",
            in_array($primeira, self::MASCULINOS, true) => "do {$nome}",
            default => "de {$nome}",
        };
    }
}
