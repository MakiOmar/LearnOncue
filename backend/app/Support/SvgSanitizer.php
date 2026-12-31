<?php

namespace App\Support;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

class SvgSanitizer
{
    private const NS = 'http://www.w3.org/2000/svg';

    private const XLINK = 'http://www.w3.org/1999/xlink';

    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse',
        'line', 'polyline', 'polygon', 'text', 'tspan', 'textPath', 'linearGradient', 'radialGradient',
        'stop', 'clipPath', 'mask', 'pattern', 'marker', 'style', 'filter', 'feGaussianBlur', 'feOffset',
        'feBlend', 'feColorMatrix', 'feComposite', 'feFlood', 'feMerge', 'feMergeNode', 'feDropShadow',
    ];

    private const ATTRIBUTES = [
        'id', 'class', 'style', 'viewBox', 'width', 'height', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy',
        'r', 'rx', 'ry', 'fx', 'fy', 'd', 'points', 'dx', 'dy', 'rotate', 'transform', 'preserveAspectRatio',
        'version', 'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-opacity',
        'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
        'opacity', 'color', 'display', 'visibility', 'overflow', 'clip-path', 'clip-rule', 'clipPathUnits',
        'mask', 'maskUnits', 'maskContentUnits', 'filter', 'filterUnits', 'primitiveUnits', 'offset',
        'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'spreadMethod', 'patternUnits',
        'patternContentUnits', 'patternTransform', 'markerWidth', 'markerHeight', 'markerUnits', 'refX',
        'refY', 'orient', 'marker-start', 'marker-mid', 'marker-end', 'font-family', 'font-size',
        'font-weight', 'font-style', 'text-anchor', 'dominant-baseline', 'letter-spacing', 'textLength',
        'lengthAdjust', 'startOffset', 'vector-effect', 'shape-rendering', 'paint-order', 'in', 'in2',
        'result', 'stdDeviation', 'mode', 'type', 'values', 'operator', 'k1', 'k2', 'k3', 'k4',
        'flood-color', 'flood-opacity', 'href', 'role', 'aria-label', 'aria-hidden',
    ];

    public static function sanitize(string $svg): string
    {
        if (trim($svg) === '' || preg_match('/<!ENTITY/i', $svg)) {
            throw new InvalidArgumentException(api_message('invalid_svg'));
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->documentElement;
        if (! $loaded || ! $root || $root->localName !== 'svg' || ! in_array($root->namespaceURI, [null, self::NS], true)) {
            throw new InvalidArgumentException(api_message('invalid_svg'));
        }

        foreach (iterator_to_array($doc->childNodes) as $node) {
            if ($node !== $root) {
                $doc->removeChild($node);
            }
        }

        self::clean($root);

        $output = $doc->saveXML($root);
        if ($output === false || preg_match('/<script|foreignObject|javascript:|\son[a-z]+\s*=/i', $output)) {
            throw new InvalidArgumentException(api_message('invalid_svg'));
        }

        return $output;
    }

    private static function clean(DOMElement $element): void
    {
        /** @var DOMAttr $attribute */
        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! self::allowedAttribute($attribute)) {
                $element->removeAttributeNode($attribute);
            }
        }

        /** @var DOMNode $child */
        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $allowed = in_array($child->localName, self::ELEMENTS, true)
                    && in_array($child->namespaceURI, [null, self::NS], true);
                if ($allowed && $child->localName === 'style' && ! self::safeCss($child->textContent)) {
                    $allowed = false;
                }
                if ($allowed) {
                    self::clean($child);
                } else {
                    $element->removeChild($child);
                }
            } elseif ($child->nodeType !== XML_TEXT_NODE && $child->nodeType !== XML_CDATA_SECTION_NODE) {
                $element->removeChild($child);
            }
        }
    }

    private static function allowedAttribute(DOMAttr $attribute): bool
    {
        $name = $attribute->localName;
        $namespace = $attribute->namespaceURI;
        if ($namespace !== null && ! ($namespace === self::XLINK && $name === 'href')) {
            return false;
        }
        if (! in_array($name, self::ATTRIBUTES, true)) {
            return false;
        }

        $value = trim($attribute->value);
        if ($name === 'href') {
            return (bool) preg_match('/^#[\w\-.:]+$/', $value);
        }

        return self::safeCss($value);
    }

    private static function safeCss(string $value): bool
    {
        $compact = strtolower(preg_replace('/\s+/', '', $value));
        if (preg_match('/javascript:|vbscript:|data:|expression\(|@import|behavior:|-moz-binding|\\\\|\/\*/', $compact)) {
            return false;
        }
        if (preg_match_all('/url\(([^)]*)\)?/', $compact, $matches)) {
            foreach ($matches[1] as $target) {
                if (! str_starts_with(trim($target, '\'"'), '#')) {
                    return false;
                }
            }
        }

        return true;
    }
}
