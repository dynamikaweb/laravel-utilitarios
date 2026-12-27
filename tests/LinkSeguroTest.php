<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use DynamikaSolucoesWeb\Utilitarios\Regras\LinkSeguro;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\TestWith;

class LinkSeguroTest extends TestCase
{
    #[TestWith(['https://x.teste', true])]
    #[TestWith(['mailto:a@x.teste', true])]
    #[TestWith(['tel:+555433331234', true])]
    #[TestWith(['/noticias', true])]
    #[TestWith(['javascript:alert(1)', false])]
    #[TestWith(["java\nscript:alert(1)", false])]
    #[TestWith(['java&#115;cript:alert(1)', false])]
    #[TestWith([' JavaScript:alert(1)', false])]
    #[TestWith(['data:text/html,x', false])]
    public function test_so_enderecos_que_nao_executam_nada(string $link, bool $seguro): void
    {
        $this->assertSame($seguro, LinkSeguro::seguro($link));
        $this->assertSame($seguro, Validator::make(['link' => $link], ['link' => new LinkSeguro])->passes());
    }
}
