<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
        'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'span', 'div', 'hr', 'sub', 'sup', 'iframe',
    ];

    private const ALLOWED_ATTRS = [
        'href', 'src', 'alt', 'title', 'class', 'width', 'height',
        'colspan', 'rowspan', 'target', 'rel', 'allow', 'allowfullscreen',
        'frameborder',
    ];

    private const IFRAME_HOSTS = [
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'youtube-nocookie.com',
        'player.vimeo.com',
    ];

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="sanitize-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('sanitize-root');
        if (! $root) {
            return '';
        }

        self::cleanChildren($root);

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return $clean;
    }

    /**
     * @param  array<int, mixed>|null  $items
     * @return array<int, mixed>|null
     */
    public static function sanitizeList(?array $items): ?array
    {
        if ($items === null) {
            return null;
        }

        return array_map(function ($item) {
            return is_string($item) ? self::sanitize($item) : $item;
        }, $items);
    }

    /**
     * @param  array<int, mixed>|null  $faqs
     * @return array<int, mixed>|null
     */
    public static function sanitizeFaqs(?array $faqs): ?array
    {
        if ($faqs === null) {
            return null;
        }

        return array_map(function ($faq) {
            if (! is_array($faq)) {
                return $faq;
            }
            if (isset($faq['question']) && is_string($faq['question'])) {
                $faq['question'] = self::sanitize($faq['question']);
            }
            if (isset($faq['answer']) && is_string($faq['answer'])) {
                $faq['answer'] = self::sanitize($faq['answer']);
            }

            return $faq;
        }, $faqs);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public static function sanitizeKeys(array $fields, array $keys): array
    {
        foreach ($keys as $key) {
            if (isset($fields[$key]) && is_string($fields[$key])) {
                $fields[$key] = self::sanitize($fields[$key]);
            }
        }

        return $fields;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
            if (($tag === 'iframe' && ! self::iframeAllowed($child)) || ($tag === 'img' && ! $child->hasAttribute('src'))) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);
        }
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $remove = [];
        foreach ($element->attributes ?? [] as $attribute) {
            $name = strtolower($attribute->name);
            if (str_starts_with($name, 'on') || ! in_array($name, self::ALLOWED_ATTRS, true)) {
                $remove[] = $attribute->name;
                continue;
            }
            if (in_array($name, ['href', 'src'], true) && ! self::safeUrl($attribute->value, $tag)) {
                $remove[] = $attribute->name;
            }
        }

        foreach ($remove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function safeUrl(string $url, string $tag): bool
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//')) {
            return false;
        }
        if (str_starts_with($url, '#') || str_starts_with($url, '/')) {
            return $tag !== 'iframe';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme === '') {
            return $tag !== 'iframe' && ! preg_match('/^[a-z][a-z0-9+.-]*:/i', $url);
        }
        if (! in_array($scheme, ['http', 'https', 'mailto'], true)) {
            return false;
        }
        if ($scheme === 'mailto') {
            return $tag === 'a';
        }

        if ($tag === 'iframe') {
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));

            return in_array($host, self::IFRAME_HOSTS, true);
        }

        return true;
    }

    private static function iframeAllowed(DOMElement $element): bool
    {
        return $element->hasAttribute('src') && self::safeUrl($element->getAttribute('src'), 'iframe');
    }
}
