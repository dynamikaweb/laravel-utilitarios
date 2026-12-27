<?php

namespace DynamikaSolucoesWeb\Utilitarios\Html;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

class LimpadorHtml
{
    protected const ELEMENTOS = [
        'p' => [], 'div' => [], 'span' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [], 'del' => [], 'ins' => [],
        'sub' => [], 'sup' => [], 'small' => [], 'mark' => [], 'abbr' => [], 'cite' => [], 'q' => ['cite'], 'code' => [], 'pre' => [],
        'blockquote' => ['cite'], 'center' => [], 'address' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'ul' => [], 'ol' => ['start', 'type', 'reversed'], 'li' => ['value'], 'dl' => [], 'dt' => [], 'dd' => [],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width', 'summary'], 'caption' => [], 'colgroup' => ['span', 'width'], 'col' => ['span', 'width'],
        'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope', 'width', 'height', 'valign'], 'td' => ['colspan', 'rowspan', 'width', 'height', 'valign'],
        'a' => ['href', 'target', 'rel', 'name', 'download', 'hreflang'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [], 'picture' => [], 'source' => ['src', 'srcset', 'type', 'media'],
        'video' => ['src', 'controls', 'width', 'height', 'poster', 'preload', 'muted', 'loop', 'playsinline'],
        'audio' => ['src', 'controls', 'preload', 'loop', 'muted'],
        'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'loading', 'referrerpolicy', 'title', 'scrolling'],
        'section' => [], 'article' => [], 'aside' => [], 'header' => [], 'footer' => [], 'nav' => [], 'main' => [],
        'details' => ['open'], 'summary' => [], 'time' => ['datetime'],
    ];

    protected const GLOBAIS = [
        'class', 'id', 'style', 'title', 'lang', 'dir', 'align', 'role',
        'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-hidden', 'aria-expanded', 'aria-controls', 'aria-selected',
        'data-toggle', 'data-target', 'data-bs-toggle', 'data-bs-target', 'data-parent', 'data-bs-parent',
    ];

    protected const DESCARTADOS = [
        'script', 'style', 'noscript', 'template', 'object', 'embed', 'applet', 'frame', 'frameset', 'svg', 'math',
        'form', 'input', 'button', 'select', 'textarea', 'option', 'title', 'head', 'meta', 'link', 'base',
    ];

    private ?HtmlSanitizer $sanitizer = null;

    public function limpar(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $limpo = $this->sanitizer()->sanitize($html);

        return preg_replace('#<iframe(?![^>]*\ssrc=)[^>]*>\s*</iframe>#i', '', $limpo);
    }

    /** @return list<AttributeSanitizerInterface> */
    protected function regrasDeAtributos(): array
    {
        return [new AtributosSeguros];
    }

    private function sanitizer(): HtmlSanitizer
    {
        if ($this->sanitizer) {
            return $this->sanitizer;
        }

        $config = (new HtmlSanitizerConfig())
            ->defaultAction(HtmlSanitizerAction::Block)
            ->withMaxInputLength(-1)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        foreach ($this->regrasDeAtributos() as $regra) {
            $config = $config->withAttributeSanitizer($regra);
        }

        foreach (static::ELEMENTOS as $elemento => $atributos) {
            $config = $config->allowElement($elemento, array_merge($atributos, static::GLOBAIS));
        }

        foreach (static::DESCARTADOS as $elemento) {
            $config = $config->dropElement($elemento);
        }

        return $this->sanitizer = new HtmlSanitizer($config);
    }
}
