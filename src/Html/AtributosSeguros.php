<?php

namespace DynamikaSolucoesWeb\Utilitarios\Html;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

class AtributosSeguros implements AttributeSanitizerInterface
{
    public const IFRAME_HOSTS = [
        'google.com', 'google.com.br', 'googleusercontent.com',
        'youtube.com', 'youtube-nocookie.com', 'youtu.be',
        'vimeo.com', 'facebook.com', 'instagram.com', 'spotify.com', 'soundcloud.com',
        'canva.com', 'issuu.com', 'calameo.com', 'slideshare.net', 'scribd.com',
    ];

    private const CSS_PERIGOSO = '#/\*|(?:url|src|image|image-set|cross-fade|expression)\s*\(|javascript:|vbscript:|behavior\s*:|-moz-binding|@import|(?<![\w-])position\s*:(?!\s*(?:static|relative)\b)#i';

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['src', 'style', 'srcset', 'poster'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return match ($attribute) {
            'src' => $element === 'iframe' ? $this->iframe($value) : $value,
            'style' => $this->cssPerigoso($element === 'iframe' ? $this->semPosicaoDoVideo($value) : $value) ? null : $value,
            'srcset', 'poster' => $this->enderecosSimples($value),
            default => $value,
        };
    }

    public static function iframePermitido(string $url): bool
    {
        $partes = parse_url(trim($url));
        $host = strtolower($partes['host'] ?? '');

        if (($partes['scheme'] ?? '') !== 'https' || $host === '') {
            return false;
        }

        foreach (self::IFRAME_HOSTS as $permitido) {
            if ($host === $permitido || str_ends_with($host, '.' . $permitido)) {
                return true;
            }
        }

        return false;
    }

    private function cssPerigoso(string $css): bool
    {
        $css = html_entity_decode($css);
        $semEscape = preg_replace_callback('/\\\\(?:([0-9a-f]{1,6})\s?|(.))/isu', fn (array $m) => isset($m[2]) ? $m[2] : (mb_chr((int) hexdec($m[1]), 'UTF-8') ?: ''), $css);

        return $semEscape === null || preg_match(self::CSS_PERIGOSO, $css) || preg_match(self::CSS_PERIGOSO, $semEscape);
    }

    private function semPosicaoDoVideo(string $css): string
    {
        return (string) preg_replace('/(?<![\w-])position\s*:\s*absolute\s*(?=;|$)/i', '', $css);
    }

    private function iframe(string $url): ?string
    {
        return self::iframePermitido($url) ? $url : null;
    }

    private function enderecosSimples(string $valor): ?string
    {
        foreach (preg_split('/,(?=\s*\S)/', $valor) as $item) {
            $url = strtok(trim($item), ' ');
            if ($url !== false && preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) && ! preg_match('#^https?://#i', $url)) {
                return null;
            }
        }

        return $valor;
    }
}
