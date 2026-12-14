<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list sanitizer for the small amount of HTML admins may use in assessment questions.
 * Mirrors resources/js/utils/safeHtml.js (which also sanitizes at render time).
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'b', 'strong', 'i', 'em', 'u', 's', 'small', 'mark', 'sub', 'sup', 'br', 'hr',
        'p', 'div', 'span', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'code', 'pre', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'img',
    ];

    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math',
        'form', 'input', 'textarea', 'select', 'button', 'link', 'meta', 'base',
    ];

    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if ($html === '' || ! str_contains($html, '<')) {
            return $html;
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__root') ?? $doc->documentElement;
        if (! $root) {
            return e(strip_tags($html));
        }

        self::cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                self::cleanChildren($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $keep = $name === 'class'
                    || ($tag === 'a' && $name === 'href' && self::isSafeUrl($attr->value))
                    || ($tag === 'img' && $name === 'src' && self::isSafeUrl($attr->value, true))
                    || ($tag === 'img' && $name === 'alt')
                    || (in_array($tag, ['td', 'th'], true) && in_array($name, ['colspan', 'rowspan'], true));

                if (! $keep) {
                    $child->removeAttribute($attr->name);
                }
            }

            if ($tag === 'a') {
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer nofollow');
            }

            self::cleanChildren($child);
        }
    }

    private static function isSafeUrl(string $value, bool $allowDataImage = false): bool
    {
        $v = strtolower(trim($value));

        if (str_starts_with($v, '//')) {
            return false;
        }
        if (str_starts_with($v, 'https://') || str_starts_with($v, 'http://') || str_starts_with($v, '/')) {
            return true;
        }

        return $allowDataImage && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $v) === 1;
    }
}
