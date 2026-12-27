<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Html\AtributosSeguros;
use DynamikaSolucoesWeb\Utilitarios\Html\LimpadorHtml;
use DynamikaSolucoesWeb\Utilitarios\Tests\Fixtures\Registro;
use PHPUnit\Framework\Attributes\TestWith;

class HtmlTest extends TestCase
{
    private function limpar(?string $html): ?string
    {
        return (new LimpadorHtml)->limpar($html);
    }

    #[TestWith(['<script>alert(1)</script>'])]
    #[TestWith(['<img src=x onerror=alert(1)>'])]
    #[TestWith(['<a href="javascript:alert(1)">x</a>'])]
    #[TestWith(['<a href="java&#10;script:alert(1)">x</a>'])]
    #[TestWith(['<svg><script>alert(1)</script></svg>'])]
    #[TestWith(['<form action="//x.teste"><input name="alert(1)"></form>'])]
    #[TestWith(['<iframe srcdoc="<script>alert(1)</script>"></iframe>'])]
    #[TestWith(['<img srcset="javascript:alert(1) 1x">'])]
    #[TestWith(['<style>body{x:alert(1)}</style>'])]
    public function test_script_nao_passa(string $html): void
    {
        $this->assertStringNotContainsString('alert(1)', $this->limpar("<p>texto</p>{$html}"));
        $this->assertStringContainsString('<p>texto</p>', $this->limpar("<p>texto</p>{$html}"));
    }

    #[TestWith(['background:url(//x.teste/a.png)'])]
    #[TestWith(['background:u\72l(//x.teste)'])]
    #[TestWith(['background:u\000072 l(//x.teste)'])]
    #[TestWith(['background:\url(//x.teste)'])]
    #[TestWith(['background:ur/**/l(//x.teste)'])]
    #[TestWith(["background:image-set('//x.teste' 1x)"])]
    #[TestWith(['position:fixed'])]
    #[TestWith(['pos\69tion:fixed'])]
    #[TestWith(['position:/**/fixed'])]
    #[TestWith(['position:absolute;inset:0'])]
    #[TestWith(['position : sticky'])]
    #[TestWith(['color:red;POSITION:FIXED'])]
    #[TestWith(['--a:fixed;position:var(--a)'])]
    public function test_css_que_busca_de_fora_ou_cobre_a_pagina_e_descartado(string $css): void
    {
        $this->assertStringNotContainsString('style', $this->limpar('<p style="' . $css . '">texto</p>'));
    }

    #[TestWith(['text-align: center; color: #333'])]
    #[TestWith(['position: relative'])]
    #[TestWith(['list-style-position: inside'])]
    #[TestWith(['background-position: center'])]
    #[TestWith(['mso-number-format:\@'])]
    #[TestWith(['margin:0 0 6pt'])]
    public function test_formatacao_comum_continua(string $css): void
    {
        $this->assertStringContainsString('style', $this->limpar('<p style="' . $css . '">texto</p>'));
    }

    public function test_conteudo_do_editor_continua_inteiro(): void
    {
        $html = '<h2>Título</h2><p>Texto <strong>forte</strong></p><table><tbody><tr><td colspan="2">célula</td></tr></tbody></table><img src="/uploads/a.png" alt="foto" />';

        $this->assertSame($html, html_entity_decode($this->limpar($html)));
        $this->assertSame('', $this->limpar(''));
        $this->assertNull($this->limpar(null));
    }

    public function test_link_leva_noopener(): void
    {
        $this->assertStringContainsString('rel="noopener noreferrer"', $this->limpar('<a href="https://x.teste">x</a>'));
    }

    #[TestWith(['https://www.youtube.com/embed/1', true])]
    #[TestWith(['https://player.vimeo.com/video/1', true])]
    #[TestWith(['http://www.youtube.com/embed/1', false])]
    #[TestWith(['https://youtube.com.x.teste/embed/1', false])]
    #[TestWith(['https://falsoyoutube.com/embed/1', false])]
    #[TestWith(['//youtube.com/embed/1', false])]
    public function test_video_so_dos_sites_permitidos(string $url, bool $permitido): void
    {
        $this->assertSame($permitido, AtributosSeguros::iframePermitido($url));
        $this->assertSame($permitido, str_contains($this->limpar("<iframe src=\"{$url}\"></iframe>"), '<iframe'));
    }

    public function test_video_incorporado_do_canva_e_do_vimeo_mantem_o_tamanho(): void
    {
        $html = '<div style="position: relative; padding-top: 56.25%%"><iframe style="%s; width: 100%%; height: 100%%; top: 0; left: 0" src="%s"></iframe></div>';
        $estilos = fn (string $posicao, string $url) => substr_count($this->limpar(sprintf($html, $posicao, $url)), 'style=');

        foreach (['https://www.canva.com/design/x/view?embed', 'https://player.vimeo.com/video/1'] as $url) {
            $this->assertSame(2, $estilos('position: absolute', $url));
            $this->assertSame(1, $estilos('position: fixed', $url));
            $this->assertSame(1, $estilos('position: absolute; background: u\72l(//x.teste)', $url));
        }
    }

    public function test_cast_limpa_ao_gravar_e_aceita_outro_limpador(): void
    {
        $registro = new Registro(['texto' => '<p onclick="x()">a</p><img src="/a.png">', 'resumo' => '<p>a</p><img src="/a.png">']);

        $this->assertSame('<p>a</p><img src="/a.png" />', $registro->getAttributes()['texto']);
        $this->assertSame('<p>a</p>', $registro->getAttributes()['resumo']);
        $this->assertNull((new Registro(['texto' => null]))->texto);
    }
}
