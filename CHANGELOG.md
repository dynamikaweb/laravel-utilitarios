# Changelog

## 1.2.0

- `Lgpd\DocumentosPessoais`: acha e mascara CPF e RG em texto e em HTML, inclusive pela coluna da tabela.
- `Lgpd\DadosSensiveis`: acha dado de saúde, de criança ou adolescente e endereço de pessoa, para avisar antes de publicar.

## 1.1.0

- `Banco\ColunaDeBusca`: coluna com o texto já tratado, calculada pelo banco. `buscar($valor)`, sem a lista de colunas, procura nela. A forma antiga continua valendo.
- `nº`, `1ª` e `m²` são achados na busca do PostgreSQL: a palavra procurada virava `no` e a coluna, `n`.

## 1.0.1

- Busca por palavras no PostgreSQL: a coluna é tratada uma vez por linha, e não uma vez por palavra. Oito palavras custavam oito vezes mais.

## 1.0.0

- Casts de data, data e hora e hora no formato brasileiro, HTML limpo e segredo cifrado.
- Limpeza de HTML com conferência de CSS, vídeos incorporados e endereços de imagem.
- Busca por palavras sem acento e ano e mês em cada banco.
- Textos: celular, e-mail mascarado, nome no e-mail, preposição e célula de planilha.
- Regra de link seguro.
- Estados, municípios com localização e cidades próximas no navegador.
- Feriados nacionais.
