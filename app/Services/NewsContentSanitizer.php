<?php

namespace App\Services;

use DOMAttr;
use DOMDocument;
use DOMElement;
use RuntimeException;

class NewsContentSanitizer
{
    private const ALLOWED_TAGS = '<p><br><b><strong><i><em><u><s><h1><h2><h3><ul><ol><li><blockquote><a><span>';

    public function sanitize(string $content): string
    {
        $contentWithoutDangerousElements = preg_replace(
            '/<(script|style|iframe|object|svg|math)\b[^>]*>.*?<\/\1\s*>/is',
            '',
            $content,
        );
        $allowedMarkup = strip_tags(
            is_string($contentWithoutDangerousElements) ? $contentWithoutDangerousElements : $content,
            self::ALLOWED_TAGS,
        );
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div>'.$allowedMarkup.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        if (! $loaded) {
            throw new RuntimeException('Berita gagal dibersihkan dari markup yang tidak aman.');
        }

        $container = $document->getElementsByTagName('div')->item(0);

        if (! $container instanceof DOMElement) {
            throw new RuntimeException('Konten berita tidak dapat diproses dengan aman.');
        }

        $elements = [];
        foreach ($container->getElementsByTagName('*') as $element) {
            $elements[] = $element;
        }

        foreach ($elements as $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }

            if ($element->tagName === 'span' && $element->getAttribute('class') === 'ql-ui') {
                $element->parentNode?->removeChild($element);

                continue;
            }

            $attributes = [];
            foreach ($element->attributes as $attribute) {
                $attributes[] = $attribute;
            }

            foreach ($attributes as $attribute) {
                if (! $attribute instanceof DOMAttr
                    || ! $this->isAllowedAttribute($element, $attribute)) {
                    $element->removeAttributeNode($attribute);
                }
            }
        }

        $sanitizedContent = '';
        foreach ($container->childNodes as $childNode) {
            $sanitizedContent .= $document->saveHTML($childNode);
        }

        return $sanitizedContent;
    }

    public function hasVisibleText(string $content): bool
    {
        $plainText = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/[^\s\p{Z}\x{200B}]/u', $plainText) === 1;
    }

    private function isAllowedAttribute(DOMElement $element, DOMAttr $attribute): bool
    {
        $tagName = strtolower($element->tagName);
        $attributeName = strtolower($attribute->name);
        $attributeValue = trim($attribute->value);

        if ($tagName === 'a' && $attributeName === 'href') {
            return $this->hasSafeLinkScheme($attributeValue);
        }

        if (in_array($tagName, ['p', 'h1', 'h2', 'h3', 'li', 'blockquote'], true)
            && $attributeName === 'class') {
            return preg_match('/\Aql-align-(?:left|center|right|justify)\z/', $attributeValue) === 1;
        }

        return $tagName === 'li'
            && $attributeName === 'data-list'
            && in_array($attributeValue, ['bullet', 'ordered'], true);
    }

    private function hasSafeLinkScheme(string $href): bool
    {
        $decodedHref = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalizedHref = preg_replace('/[\x00-\x20\x7f]+/u', '', $decodedHref);

        if (! is_string($normalizedHref) || $normalizedHref === '') {
            return false;
        }

        $scheme = parse_url($normalizedHref, PHP_URL_SCHEME);

        return $scheme === null
            || (is_string($scheme) && in_array(strtolower($scheme), ['http', 'https', 'mailto'], true));
    }
}
