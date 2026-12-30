dynamikasolucoesweb/laravel-utilitarios
=======================================

Utilitários brasileiros para sistemas Laravel: datas, limpeza de HTML, busca sem acento, textos, municípios e feriados.

Requer PHP 8.3+ e Laravel 12 ou 13. Não tem configuração, tabela nem tela.

```bash
composer require dynamikasolucoesweb/laravel-utilitarios
```

## O que cada classe faz

| Classe | Função |
|---|---|
| `Casts\DataBrasileira`, `DataHoraBrasileira`, `HoraBrasileira` | Aceitam `15/01/2026` e gravam no formato do banco |
| `Casts\HtmlLimpo` | Limpa o HTML ao gravar |
| `Casts\Segredo` | Guarda cifrado; com outra `APP_KEY`, lê vazio em vez de dar erro |
| `Html\LimpadorHtml` | Tira script, formulário e o que não vem do editor de texto |
| `Html\AtributosSeguros` | Confere CSS, vídeos incorporados e endereços de imagem |
| `Banco\BuscaTextual` | Trait: `buscar()` por palavras, sem diferenciar acento nem maiúscula |
| `Banco\ColunaDeBusca` | Coluna `texto_busca`, calculada pelo banco, para a busca não tratar o texto de cada linha |
| `Banco\Sql` | Ano e mês de uma coluna, em PostgreSQL, MySQL e SQLite |
| `Texto\Celular`, `FinalDoCelular` | Confere o DDD; mostra só os quatro últimos números |
| `Texto\EmailMascarado` | `ma*********@exemplo.gov.br`, sozinho ou no meio de um texto |
| `Texto\NomeNoEmail` | Primeiro nome para a saudação, sem deixar passar endereço de site |
| `Texto\Preposicao` | `da Prefeitura`, `do Instituto`, `de SAMAE` |
| `Texto\CelulaDePlanilha` | Impede que o texto vire fórmula no Excel |
| `Regras\LinkSeguro` | Regra de validação: só `http`, `https`, `mailto`, `tel` ou endereço do próprio site |
| `Localidades\UnidadeFederativa` | Os 27 estados |
| `Localidades\Municipios` | Municípios de um estado e o nome oficial do que foi digitado |
| `Calendario\FeriadosNacionais` | Feriados nacionais do ano, inclusive a Sexta-feira Santa |
| `Lgpd\DocumentosPessoais` | Acha CPF e RG em texto ou HTML (`noTexto`, `noHtml`) e mascara (`mascararTexto`, `mascararHtml`) |
| `Lgpd\DadosSensiveis` | Acha dado de saúde, de criança ou adolescente e endereço de pessoa (`noTexto`, `noHtml`); é um aviso para alguém conferir, não uma garantia |

## Datas

```php
protected $casts = ['publicado_em' => DataBrasileira::class];
```

O cast converte, mas não valida: `31/02/2026` vira 3 de março. Valide antes, no FormRequest.

## HTML

```php
protected $casts = ['texto' => HtmlLimpo::class];
```

Para aceitar menos, estenda o `LimpadorHtml` e informe a classe no cast:

```php
class LimpadorSemImagem extends LimpadorHtml
{
    protected const DESCARTADOS = [...LimpadorHtml::DESCARTADOS, 'img'];
}

protected $casts = ['resumo' => HtmlLimpo::class . ':' . LimpadorSemImagem::class];
```

O `style` com `position` diferente de `static` e `relative` é descartado inteiro, porque o bloco poderia cobrir a página. A exceção é o `iframe` com `position: absolute`, de que o Canva e o Vimeo dependem. Só entram vídeos dos sites de `AtributosSeguros::IFRAME_HOSTS`.

A limpeza acontece ao gravar: o texto que já está no banco só muda quando for salvo de novo.

## Busca

```php
Noticia::query()->buscar($request->busca, ['titulo', 'resumo'])->get();
```

Em tabela que cresce, guarde o texto já tratado e busque sem a lista de colunas (em 164 mil linhas, de 2,9 s para 0,07 s):

```php
ColunaDeBusca::criar($table, ['titulo', 'resumo']); // na migration

Noticia::query()->buscar($request->busca)->get();
```

O banco atualiza a coluna sozinho e não aceita gravação nela: quem copia linhas inteiras precisa deixá-la de fora. O `replicate()` do Laravel já deixa.

Os nomes das colunas entram direto na consulta: nunca use o que veio da requisição. A busca é para PostgreSQL; no SQLite, dos testes, o acento da coluna não é ignorado.

## Municípios

```php
$municipios = new Municipios;

$municipios->daUf(UnidadeFederativa::RS);
$municipios->nomeOficial('sao jose do ouro', UnidadeFederativa::RS); // São José do Ouro
$municipios->existe('Florianópolis', UnidadeFederativa::RS);         // false
```

São 5.571 nomes, com latitude e longitude, em `dados/municipios.json`. O mesmo arquivo atende o JavaScript, que sugere as cidades próximas da pessoa:

```js
resolve: { alias: { '@utilitarios': fileURLToPath(new URL('./vendor/dynamikasolucoesweb/laravel-utilitarios/resources/js', import.meta.url)) } }
```

```js
import { cidadesProximas, SemLocal } from '@utilitarios/localizacao.js';

const cidades = await cidadesProximas(6); // [{ nome, uf, km }]
```

A lista só é baixada depois que a pessoa permite a localização, que não sai do navegador. Quando não dá certo, o erro é um `SemLocal`, com a mensagem pronta para mostrar.

## Testes

```bash
vendor/bin/phpunit
node --test "tests/js/*.test.mjs"
```

Os testes de JavaScript não instalam nada e pedem Node 22.15 ou mais novo.
