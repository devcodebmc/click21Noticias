<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

class ArticleHtmlSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u',
        'blockquote', 'ul', 'ol', 'li', 'a', 'img', 'hr',
    ];

    public static function sanitize(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);

        $document->loadHTML(
            '<?xml encoding="utf-8" ?><div>'.$html.'</div>',
            LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        $container = $document->getElementsByTagName('div')->item(0);

        if (! $container) {
            return '';
        }

        self::sanitizeChildren($container);

        $result = '';

        foreach ($container->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMText) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $parent->removeChild($child);

                continue;
            }

            $tag = strtolower($child->tagName);

            if (! in_array($tag, self::ALLOWED_ELEMENTS, true)) {
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math'], true)) {
                    $parent->removeChild($child);
                } else {
                    self::sanitizeChildren($child);
                    self::unwrap($child);
                }

                continue;
            }

            $allowedAttributes = match ($tag) {
                'a' => ['href', 'title'],
                'img' => ['src', 'alt', 'title', 'width', 'height'],
                default => [],
            };

            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);

                if (! in_array($name, $allowedAttributes, true)) {
                    $child->removeAttributeNode($attribute);

                    continue;
                }

                if (in_array($name, ['href', 'src'], true) && ! self::isSafeUrl($attribute->value, $tag === 'img')) {
                    $child->removeAttribute($name);
                }
            }

            if ($tag === 'img') {
                $child->setAttribute('loading', 'lazy');
                $child->setAttribute('decoding', 'async');
            }

            self::sanitizeChildren($child);
        }
    }

    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if (! $parent) {
            return;
        }

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private static function isSafeUrl(string $url, bool $image): bool
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x20]/', $url)) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($scheme === null) {
            return ! str_starts_with($url, '//');
        }

        return $image
            ? in_array(strtolower($scheme), ['http', 'https'], true)
            : in_array(strtolower($scheme), ['http', 'https', 'mailto'], true);
    }
}
