<?php

declare(strict_types=1);

namespace App\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist asosidagi HTML tozalagich. Faqat ro'yxatdagi teglar/atributlar qoladi,
 * skript/uslub/iframe va on* handlerlar olib tashlanadi, href/src sxemalari tekshiriladi.
 * Maqsad: admin yozgan HTML/Markdown'da XSS bo'lmasligi.
 */
final class HtmlSanitizer
{
    /** @var array<string, list<string>> teg => ruxsat etilgan atributlar */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'small' => [], 'mark' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'code' => [], 'pre' => [],
        'a' => ['href', 'title'], 'img' => ['src', 'alt', 'title'],
        'span' => [], 'div' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    /** Butunlay (matni bilan) o'chiriladigan xavfli teglar. */
    private const STRIP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base', 'noscript'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        // <?xml encoding> — mbstring'siz UTF-8'ni majburlash usuli.
        $doc->loadHTML(
            '<?xml encoding="UTF-8">' . '<body>' . $html . '</body>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body instanceof DOMNode) {
            return '';
        }

        self::sanitizeNode($body);

        $out = '';
        foreach (iterator_to_array($body->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** Boolean: havola/manba sxemasi xavfsizmi (http/https/mailto/relativ/anchor). */
    public static function safeUrl(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '') {
            return false;
        }
        // javascript:, data:, vbscript: va boshqa sxemalarni rad etamiz.
        if ($url[0] === '#' || $url[0] === '/') {
            return true;
        }
        if (preg_match('#^(https?:|mailto:)#i', $url) === 1) {
            return true;
        }
        // Sxemasiz (relativ) havola: ":" dan oldin sxema bo'lmasligi kerak.
        return preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url) !== 1;
    }

    /** Depth-first: avval bolalar tozalanadi, keyin tegning o'zi haqida qaror. */
    private static function sanitizeNode(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue; // matn tugunlari xavfsiz
            }

            self::sanitizeNode($child);
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::STRIP, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!array_key_exists($tag, self::ALLOWED)) {
                // Noma'lum, ammo zararsiz teg — bolalarini (allaqachon toza) yuqoriga ko'taramiz.
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);
        }
    }

    /** @param list<string> $allowed */
    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }
            if (($name === 'href' || $name === 'src') && !self::safeUrl($attr->nodeValue)) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        // Tashqi havolalarni xavfsizlash.
        if (strtolower($el->tagName) === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener nofollow ugc');
        }
    }
}
