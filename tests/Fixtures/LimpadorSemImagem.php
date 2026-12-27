<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests\Fixtures;

use DynamikaSolucoesWeb\Utilitarios\Html\LimpadorHtml;

class LimpadorSemImagem extends LimpadorHtml
{
    protected const DESCARTADOS = [...LimpadorHtml::DESCARTADOS, 'img'];
}
