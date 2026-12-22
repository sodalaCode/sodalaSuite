<?php

namespace wcf\util;

/**
 * Provides methods to detect active content in SVG images and other XML files. Browsers execute
 * it as soon as the file is opened directly, even though it is inert inside an `<img>`.
 *
 * @since 6.2
 */
final class SvgUtil
{
    private const FORBIDDEN_ELEMENTS = [
        'audio',
        'base',
        'embed',
        'form',
        'handler',
        'iframe',
        'link',
        'listener',
        'meta',
        'object',
        'script',
        'video',
    ];

    private const ANIMATION_ELEMENTS = [
        'animate',
        'animatecolor',
        'animatemotion',
        'animatetransform',
        'set',
    ];

    private const NAMESPACE_XHTML = 'http://www.w3.org/1999/xhtml';

    /**
     * Returns false if the file is not well-formed or if it contains active content.
     */
    public static function isSafeFile(string $filename): bool
    {
        $content = @\file_get_contents($filename);

        return $content !== false && self::isSafe($content);
    }

    /**
     * Returns false if the document is not well-formed or if it contains active content.
     */
    public static function isSafe(string $content): bool
    {
        if ($content === '') {
            return false;
        }

        $useInternalErrors = \libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            // Entities are intentionally not substituted.
            if (!$document->loadXML($content, \LIBXML_NONET)) {
                return false;
            }
        } finally {
            \libxml_clear_errors();
            \libxml_use_internal_errors($useInternalErrors);
        }

        // Entities could be used to hide any of the content that is rejected below.
        if ($document->doctype !== null && $document->doctype->entities->length > 0) {
            return false;
        }

        $xpath = new \DOMXPath($document);

        // `<?xml-stylesheet` is able to load a XSLT stylesheet that generates a HTML document.
        if ($xpath->query('//processing-instruction()')->length > 0) {
            return false;
        }

        foreach ($xpath->query('//*') as $element) {
            \assert($element instanceof \DOMElement);
            if (!self::isSafeElement($element)) {
                return false;
            }
        }

        return true;
    }

    private static function isSafeElement(\DOMElement $element): bool
    {
        $name = \strtolower($element->localName);

        if (
            $element->namespaceURI === self::NAMESPACE_XHTML
            || \in_array($name, self::FORBIDDEN_ELEMENTS, true)
        ) {
            return false;
        }

        foreach ($element->attributes as $attribute) {
            $attributeName = \strtolower($attribute->localName);

            if (\str_starts_with($attributeName, 'on')) {
                return false;
            }

            if (\in_array($attributeName, ['href', 'src', 'action'], true) && !self::isSafeUrl($attribute->value)) {
                return false;
            }

            // Animations are able to replace the value of an attribute.
            if (
                $attributeName === 'attributename'
                && \in_array($name, self::ANIMATION_ELEMENTS, true)
                && \preg_match('~^\s*(?:[^:]+:)?(?:href|on.*)\s*$~i', $attribute->value)
            ) {
                return false;
            }
        }

        return true;
    }

    private static function isSafeUrl(string $url): bool
    {
        // Browsers ignore control characters and whitespaces.
        $url = \preg_replace('~[\x00-\x20]+~', '', $url);

        if (!\preg_match('~^([a-z][a-z0-9+.\-]*):~i', $url, $matches)) {
            return true;
        }

        return match (\strtolower($matches[1])) {
            'http', 'https' => true,
            'data' => (bool)\preg_match('~^data:image/(?:png|jpe?g|gif|webp|avif);~i', $url),
            default => false,
        };
    }
}
