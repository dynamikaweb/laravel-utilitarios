<?php

namespace DynamikaSolucoesWeb\Utilitarios\Lgpd;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

class DocumentosPessoais
{
    private const string CPF_PONTUADO = '/(?<![\d.\/-])\d{3}\.\d{3}\.\d{3}\s?[-–\/.]\s?\d{2}(?![\d\/-])/u';

    private const string CPF_ROTULADO = '/\bC\.?P\.?F\.?(?![\p{L}])\D{0,25}?(?<![\d.\/-])(\d{3}[.\s]?\d{3}[.\s]?\d{3}[-–.\s\/]?\d{2})(?![\d\/-])/iu';

    private const string RG_ROTULADO = '/(?:\bR\.?G\.?(?![\p{L}])|\bidentidade\b)(?:(?!C\.?P\.?F)\D){0,25}?((?:\d{1,3}(?:\.\d{3}){1,3}|\d{5,13})(?:\s?-\s?[\dX])?)(?![\d\/])/iu';

    private const string CPF_NA_CELULA = '/(?<![\d.\/-])\d{3}[.\s]?\d{3}[.\s]?\d{3}[-–.\s\/]?\d{2}(?![\d\/-])/u';

    private const string RG_NA_CELULA = '/(?<![\d.\/-])(?:\d{1,3}(?:\.\d{3}){1,3}|\d{5,13})(?:\s?-\s?[\dX])?(?![\d\/])/iu';

    private const string BLOCOS = '/^(p|div|li|td|th|tr|table|tbody|thead|tfoot|h[1-6]|blockquote|caption|dt|dd|ul|ol|dl|center|body)$/';

    /** @return list<array{tipo: string, trecho: string}> */
    public static function noHtml(?string $html): array
    {
        $achados = [];

        foreach (self::blocos(self::abrir((string) $html)) as $nos) {
            $texto = self::textoDe($nos);
            array_push($achados, ...self::trechos($texto, self::rotulosDaTabela($nos[0])));
        }

        return $achados;
    }

    /** @return list<array{tipo: string, trecho: string}> */
    public static function noTexto(?string $texto): array
    {
        return self::trechos((string) $texto, []);
    }

    public static function mascararHtml(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $dom = self::abrir($html);

        foreach (self::blocos($dom) as $nos) {
            $texto = self::textoDe($nos);
            $novo = self::aplicar($texto, self::achar($texto, self::rotulosDaTabela($nos[0])));

            if ($novo === $texto) {
                continue;
            }

            $inicio = 0;
            foreach ($nos as $no) {
                $tamanho = strlen($no->data);
                $no->data = substr($novo, $inicio, $tamanho);
                $inicio += $tamanho;
            }
        }

        $saida = '';
        foreach ($dom->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $filho) {
            $saida .= $dom->saveHTML($filho);
        }

        return $saida;
    }

    public static function mascararTexto(?string $texto): ?string
    {
        return $texto === null ? null : self::aplicar($texto, self::achar($texto, []));
    }

    /**
     * @param list<string> $rotulos
     * @return array<int, array{tipo: string, numero: string}>
     */
    private static function achar(string $texto, array $rotulos): array
    {
        $achados = [];
        $juntar = function (string $tipo, string $regra, int $grupo) use ($texto, &$achados) {
            preg_match_all($regra, $texto, $m, PREG_OFFSET_CAPTURE);
            ksort($achados);
            $anteriores = array_map(fn (int $p) => [$p, $p + strlen($achados[$p]['numero'])], array_keys($achados));
            $i = 0;

            foreach ($m[$grupo] ?? [] as [$numero, $posicao]) {
                while (isset($anteriores[$i]) && $anteriores[$i][1] <= $posicao) {
                    $i++;
                }
                if (isset($anteriores[$i]) && $anteriores[$i][0] < $posicao + strlen($numero)) {
                    continue;
                }
                $achados[$posicao] = ['tipo' => $tipo, 'numero' => $numero];
            }
        };

        $juntar('CPF', self::CPF_PONTUADO, 0);
        $juntar('CPF', self::CPF_ROTULADO, 1);
        if (in_array('CPF', $rotulos, true)) {
            $juntar('CPF', self::CPF_NA_CELULA, 0);
        }
        $juntar('RG', self::RG_ROTULADO, 1);
        if (in_array('RG', $rotulos, true)) {
            $juntar('RG', self::RG_NA_CELULA, 0);
        }

        ksort($achados);

        return $achados;
    }

    /** @return list<array{tipo: string, trecho: string}> */
    private static function trechos(string $texto, array $rotulos): array
    {
        $trechos = [];

        foreach (self::achar($texto, $rotulos) as $posicao => $a) {
            $antes = mb_substr((string) preg_replace('/^[\x80-\xBF]+/', '', substr($texto, max(0, $posicao - 160), min(160, $posicao))), -40);
            $depois = mb_substr(mb_strcut(substr($texto, $posicao + strlen($a['numero']), 84), 0, 80), 0, 20);
            $trechos[] = ['tipo' => $a['tipo'], 'trecho' => trim((string) preg_replace('/\s+/u', ' ', $antes . $a['numero'] . $depois))];
        }

        return $trechos;
    }

    private static function aplicar(string $texto, array $achados): string
    {
        foreach ($achados as $posicao => ['tipo' => $tipo, 'numero' => $numero]) {
            $total = preg_match_all('/[\dX]/i', $numero);
            $ordem = 0;
            $mascarado = preg_replace_callback('/[\dX]/i', function (array $m) use ($tipo, $total, &$ordem) {
                $ordem++;
                $fica = $tipo === 'CPF' ? $ordem > 3 && $ordem <= 9 : $ordem > $total - 3;

                return $fica ? $m[0] : '*';
            }, $numero);
            $texto = substr_replace($texto, $mascarado, $posicao, strlen($numero));
        }

        return $texto;
    }

    private static function abrir(string $html): DOMDocument
    {
        $dom = new DOMDocument;
        $erros = libxml_use_internal_errors(true);
        $dom->loadHTML('<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($erros);

        return $dom;
    }

    /** @return list<non-empty-list<DOMText>> */
    private static function blocos(DOMDocument $dom): array
    {
        $grupos = [];
        $aberto = [];
        $fechar = function () use (&$grupos, &$aberto) {
            if ($aberto) {
                $grupos[] = $aberto;
                $aberto = [];
            }
        };
        $andar = function (DOMNode $no) use (&$andar, &$aberto, $fechar) {
            if ($no instanceof DOMText) {
                $aberto[] = $no;

                return;
            }

            $quebra = preg_match(self::BLOCOS, $no->nodeName) || $no->nodeName === 'br';
            $quebra && $fechar();
            foreach ($no->childNodes as $filho) {
                $andar($filho);
            }
            $quebra && $fechar();
        };

        if ($corpo = $dom->getElementsByTagName('body')->item(0)) {
            $andar($corpo);
        }

        return $grupos;
    }

    /** @param  list<DOMText>  $nos */
    private static function textoDe(array $nos): string
    {
        return implode('', array_map(fn (DOMText $n) => $n->data, $nos));
    }

    /** @return list<string> */
    private static function rotulosDaTabela(DOMText $no): array
    {
        $celula = $no->parentNode;
        while ($celula && ! in_array($celula->nodeName, ['td', 'th'], true)) {
            $celula = $celula->parentNode;
        }

        $linha = $celula?->parentNode;
        if (! $celula instanceof DOMElement || ! $linha instanceof DOMElement) {
            return [];
        }

        $coluna = 0;
        $vizinha = null;
        foreach (self::celulas($linha) as $c) {
            if ($c->isSameNode($celula)) {
                break;
            }
            $coluna += max(1, (int) $c->getAttribute('colspan'));
            $vizinha = $c;
        }

        $tabela = $linha->parentNode;
        while ($tabela && $tabela->nodeName !== 'table') {
            $tabela = $tabela->parentNode;
        }

        $rotulos = $vizinha ? self::rotulo($vizinha->textContent) : [];

        foreach ($tabela instanceof DOMElement ? $tabela->getElementsByTagName('tr') : [] as $acima) {
            if ($acima->isSameNode($linha)) {
                break;
            }
            $posicao = 0;
            foreach (self::celulas($acima) as $c) {
                $largura = max(1, (int) $c->getAttribute('colspan'));
                if ($coluna >= $posicao && $coluna < $posicao + $largura) {
                    $daColuna = $largura === 1 ? self::rotulo($c->textContent) : [];
                    $rotulos = array_merge($rotulos, $daColuna);
                }
                $posicao += $largura;
            }
        }

        return array_values(array_unique($rotulos));
    }

    /** @return list<DOMElement> */
    private static function celulas(DOMElement $linha): array
    {
        return array_values(array_filter(iterator_to_array($linha->childNodes), fn (DOMNode $n) => $n instanceof DOMElement && in_array($n->nodeName, ['td', 'th'], true)));
    }

    /** @return list<string> */
    private static function rotulo(string $texto): array
    {
        $texto = trim($texto);

        if (mb_strlen($texto) > 40 || preg_match('/\d/', $texto)) {
            return [];
        }

        return array_keys(array_filter([
            'CPF' => (bool) preg_match('/\bC\.?P\.?F\b/iu', $texto),
            'RG' => (bool) preg_match('/\bR\.?G\b|\bidentidade\b/iu', $texto),
        ]));
    }
}
