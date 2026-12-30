<?php

namespace DynamikaSolucoesWeb\Utilitarios\Lgpd;

use DateTimeImmutable;
use DateTimeInterface;

class DadosSensiveis
{
    public const string SAUDE = 'saude';

    public const string MENOR = 'menor';

    public const string ENDERECO = 'endereco';

    private const string NOME = '(?-i:(?!(?:Pre[çc]o|PRE[ÇC]O|Valor|VALOR|Lance|LANCE|Taxa|TAXA|Oferta|OFERTA|Aprendiz|APRENDIZ|Percentual|Custo|CUSTO)\b)\p{Lu}[\p{L}\']+(?:\s+d[aeo]s?)?\s+\p{Lu}[\p{L}\']+)';

    private const string INICIAIS = '(?-i:(?:\p{Lu}\.\s?){2,})';

    private const string DOENCA = '(?:HIV|aids|soropositiv[oa]s?|c[âa]ncer|neoplasia|esquizofrenia|depress[ãa]o|transtorno\s+(?:mental|bipolar|depressivo|psic[óo]tico|de\s+ansiedade|do\s+espectro)|autis(?:mo|tas?)|epilepsia|alzheimer|parkinson|fibromialgia|anemia\s+falciforme|esclerose\s+m[úu]ltipla|hepatite|hansen[íi]ase|tuberculose|cardiopatia|nefropatia|aliena[çc][ãa]o\s+mental|depend[êe]ncia\s+qu[íi]mica|TEA)';

    private const array REGRAS = [
        self::SAUDE => [
            'cid' => '/\b(?-i:C\.?I\.?D\.?)(?:\s*[-–]?\s*(?:10|11))?\s*(?:n[º°o.]*)?\s*[:\-–(]?\s*(?-i:[A-Z]\s?\d{2}(?:[.\s]?\d)?)\b/iu',
            'pessoa_com_doenca' => '/\b(?:portador(?:a|es|as)?(?:\(a\))?\s+d[aeo]s?|acometid[oa]s?\s+(?:por|de|pel[ao])|diagnosticad[oa]s?\s+com|sofre\s+de|em\s+tratamento\s+(?:de|contra)|diagn[óo]stico\s+de|(?:pessoas?|pacientes?|servidor(?:a|es)?|crian[çc]as?|alun[oa]s?)\s+com)\s+(?:\p{L}+\s+){0,3}?' . self::DOENCA . '\b/iu',
            'paciente' => '/\b(?-i:[Pp]aciente|PACIENTE):?\s+(?:(?-i:[Ss]r\.?ª?|[Ss]ra\.?)\s+)?(?:' . self::NOME . '|' . self::INICIAIS . ')/iu',
            'licenca' => '/\blicen[çc]a\b[^.;·]{0,60}?\b(?:tratamento\s+de\s+sa[úu]de|tratamento\s+da\s+(?:pr[óo]pria\s+)?sa[úu]de|doen[çc]a\s+em\s+pessoa)\b|\blicen[çc]a\s+m[ée]dica\b|\baux[íi]lio[-\s]doen[çc]a\b/iu',
            'incapacidade' => '/\b(?:invalidez|incapacidade)\s+(?:total\s+e\s+)?permanente\b(?=[^.;·]{0,120}\bservidora?\b)|\bservidora?\b[^.;·]{0,120}\b(?:invalidez|incapacidade)\b/iu',
        ],
        self::MENOR => [
            'nome' => '/\b(?-i:[oa]|d[oa]|a[oa]|à|pel[oa]|O|A)\s+(?-i:menor|crian[çc]a|adolescente|infante)\s+(?:' . self::NOME . '|' . self::INICIAIS . ')/iu',
            'alcunha' => '/\bmenor(?:es)?\s+(?:imp[úu]bere|p[úu]bere)s?\b|\bmenor(?:es)?\s+de\s+idade\s*,?\s*(?:' . self::NOME . '|' . self::INICIAIS . ')/iu',
            'aluno' => '/\b(?-i:alun[oa]|estudante|Alun[oa]|Estudante):?\s+(?:' . self::NOME . '|' . self::INICIAIS . ')/iu',
            'representado' => '/\brepresentad[oa]s?\s+(?:legalmente\s+)?por\s+(?:sua|seu|seus)\s+(?:genitora?|m[ãa]e|pai|pais|av[óô]|tutora?)\b/iu',
            'guarda' => '/\b(?:guarda|tutela|acolhimento\s+institucional)\s+(?:provis[óo]ria\s+|definitiva\s+|unilateral\s+|compartilhada\s+)?d[aeo]s?\s+(?-i:menor(?:es)?|crian[çc]as?|adolescentes?)\s+(?:' . self::NOME . '|' . self::INICIAIS . ')/iu',
        ],
        self::ENDERECO => [
            'residente' => '/(?:\b(?:residente|domiciliad[oa]|moradora?|residentes|domiciliad[oa]s|moradores)\b|\bcom\s+(?:resid[êe]ncia|domic[íi]lio)\b|\bendere[çc]o\s+residencial\b)[^.;·]{0,60}?(?:\b(?-i:Rua|RUA|rua|Av\b|AV\b|Avenida|AVENIDA|avenida|Travessa|TRAVESSA|Rodovia|RODOVIA|Estrada|ESTRADA|Linha|LINHA|Servid[ãa]o|Alameda|Pra[çc]a|S[íi]tio|S[ÍI]TIO|Ch[áa]cara|Fazenda|Povoado|Quadra|R\.)|\bCEP\b)/iu',
        ],
    ];

    private const string NASCIMENTO = '/\b(?:nascid[oa]\s*(?:em|aos?|no\s+dia)?|data\s+de\s+nascimento|nascimento|D\.?N\.?)\s*[:\-–]?\s*(\d{1,2})(?:º)?\s*(?:[\/.\-]\s*(\d{1,2})\s*[\/.\-]|\s+de\s+(\p{L}+)\s+de)\s*(\d{4})\b/iu';

    private const array MESES = ['janeiro' => 1, 'fevereiro' => 2, 'março' => 3, 'marco' => 3, 'abril' => 4, 'maio' => 5, 'junho' => 6, 'julho' => 7, 'agosto' => 8, 'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12];

    private const int VOLTA = 60;

    private const int JANELA = 4 * (self::VOLTA + 1);

    /** @return list<array{tipo: string, trecho: string, regra: string}> */
    public static function noTexto(?string $texto, DateTimeInterface $hoje): array
    {
        $texto = trim((string) preg_replace(['/\s+/u', '/(?: ?· ?)+/u'], [' ', ' · '], (string) $texto), ' ·');
        $achados = [];

        foreach (self::REGRAS as $tipo => $regras) {
            foreach ($regras as $regra => $padrao) {
                preg_match_all($padrao, $texto, $m, PREG_OFFSET_CAPTURE);
                foreach ($m[0] ?? [] as [$trecho, $posicao]) {
                    $achados[] = ['tipo' => $tipo, 'regra' => $regra, 'de' => $posicao, 'ate' => $posicao + strlen($trecho)];
                }
            }
        }

        preg_match_all(self::NASCIMENTO, $texto, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($m as $n) {
            if (self::menorDeIdade((int) $n[1][0], $n[2][0] !== '' ? (int) $n[2][0] : self::MESES[mb_strtolower($n[3][0])] ?? 0, (int) $n[4][0], $hoje)) {
                $achados[] = ['tipo' => self::MENOR, 'regra' => 'nascimento', 'de' => $n[0][1], 'ate' => $n[0][1] + strlen($n[0][0])];
            }
        }

        usort($achados, fn (array $a, array $b) => $a['de'] <=> $b['de']);

        $juntos = [];
        $ultimo = [];
        foreach ($achados as $a) {
            $anterior = $ultimo[$a['tipo']] ?? null;
            if ($anterior !== null && $a['de'] < $juntos[$anterior]['ate'] + self::VOLTA) {
                $juntos[$anterior]['ate'] = max($juntos[$anterior]['ate'], $a['ate']);

                continue;
            }
            $ultimo[$a['tipo']] = count($juntos);
            $juntos[] = $a;
        }

        return array_map(fn (array $a) => ['tipo' => $a['tipo'], 'trecho' => self::trecho($texto, $a['de'], $a['ate']), 'regra' => $a['regra']], $juntos);
    }

    /** @return list<array{tipo: string, trecho: string, regra: string}> */
    public static function noHtml(?string $html, DateTimeInterface $hoje): array
    {
        $separado = (string) preg_replace(['/<(?:br|\/?(?:td|th))\b[^>]*>/i', '/<\/?(?:p|div|li|tr|h[1-6]|blockquote|caption|dt|dd)\b[^>]*>/i'], [' ', ' · '], (string) $html);

        return self::noTexto(html_entity_decode(strip_tags($separado), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $hoje);
    }

    private static function menorDeIdade(int $dia, int $mes, int $ano, DateTimeInterface $hoje): bool
    {
        if (! checkdate($mes, $dia, $ano)) {
            return false;
        }

        $nasceu = new DateTimeImmutable("{$ano}-{$mes}-{$dia}");

        return $nasceu <= $hoje && $nasceu->diff($hoje)->y < 18;
    }

    private static function trecho(string $texto, int $de, int $ate): string
    {
        $antes = (string) preg_replace('/^[\x80-\xBF]+/', '', substr($texto, max(0, $de - self::JANELA), min(self::JANELA, $de)));
        $depois = mb_strcut(substr($texto, $ate, self::JANELA + 4), 0, self::JANELA);
        $inicio = mb_strlen($antes) > self::VOLTA ? (string) preg_replace('/^\S*\s/u', '', mb_substr($antes, -self::VOLTA)) : $antes;
        $fim = mb_strlen($depois) > self::VOLTA ? (string) preg_replace('/\s\S*$/u', '', mb_substr($depois, 0, self::VOLTA)) : $depois;

        return trim($inicio . substr($texto, $de, $ate - $de) . $fim);
    }
}
