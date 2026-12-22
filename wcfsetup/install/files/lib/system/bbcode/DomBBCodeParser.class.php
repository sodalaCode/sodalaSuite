<?php

namespace wcf\system\bbcode;

use wcf\data\bbcode\BBCodeCache;
use wcf\system\SingletonFactory;
use wcf\util\JSON;
use wcf\util\StringUtil;

/**
 * Parses bbcodes in the DOM and transforms them into the custom HTML element `<woltlab-metacode-marker>`.
 *
 * @author      Olaf Braun
 * @copyright   2001-2024 WoltLab GmbH
 * @license     GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since       6.1
 */
final class DomBBCodeParser extends SingletonFactory
{
    /**
     * libxml discards elements that are nested too deeply, the tags of any
     * additional levels are converted into their BBCode representation instead.
     */
    private const MAXIMUM_NESTING_DEPTH = 200;

    private \DOMDocument $document;

    /**
     * @var array{uuid: string, metacodeMarker: \DOMElement, attributeNo: int}[]
     */
    private array $useTextNodes = [];

    /**
     * tag names used to isolate bbcodes contained in source code elements
     * @var string[]
     */
    public static array $codeTagNames = ['kbd', 'pre'];

    /**
     * @var list<\DOMElement>
     */
    private array $bbcodesByAppearance = [];

    /**
     * Parses bbcodes in the given DOM document.
     */
    public function parse(\DOMDocument $document): void
    {
        $this->useTextNodes = $this->bbcodesByAppearance = [];
        $this->document = $document;
        foreach ($document->getElementsByTagName('body')->item(0)->childNodes as $node) {
            $this->convertBBCodeToMetacodeMarker($node);
        }

        // Match the opening and closing tags by finding the closest possible
        // match for each tag pair.
        //
        // [foo][foo][/foo][/bar] -> <foo2><foo1></foo1></foo2>
        // [foo][foo][/foo] -> [foo]<foo1></foo1>
        //
        // The unmatched opening tags are tracked separately for each bbcode, thus
        // the closest match is always the one that has been added last.
        $openingTags = $closingTags = [];
        foreach ($this->bbcodesByAppearance as $i => $element) {
            $name = $element->getAttribute('data-name');

            // The UUID is only set for opening tags at this point.
            if ($element->hasAttribute('data-uuid')) {
                $openingTags[$name][] = $i;

                continue;
            }

            $element->removeAttribute('data-name');

            if (!empty($openingTags[$name])) {
                $closingTags[\array_pop($openingTags[$name])] = $element;
            }
        }

        // Pair the tags by using the same UUID for both of them.
        $strayTags = [];
        $depth = 0;
        foreach ($this->bbcodesByAppearance as $i => $element) {
            if (!$element->hasAttribute('data-uuid')) {
                // We did not find any matching opening tag, consider this to be a
                // stray tag.
                $strayTags[] = $element;
            } elseif ($element->hasAttribute('data-name')) {
                if (isset($closingTags[$i]) && $depth < self::MAXIMUM_NESTING_DEPTH) {
                    $closingTags[$i]->setAttribute('data-uuid', $element->getAttribute('data-uuid'));
                    $depth++;
                } else {
                    $strayTags[] = $element;
                }
            } else {
                $depth--;
            }
        }

        // Any tag that has not been matched at this point must be converted back
        // into its BBCode representation.
        foreach ($strayTags as $element) {
            $this->insertBBCode($element);
        }

        // Get the text between the opening and closing tags
        // and remove it from the DOM.
        $nodes = [];
        foreach ($this->useTextNodes as ['uuid' => $uuid, 'metacodeMarker' => $node, 'attributeNo' => $attributeNo]) {
            $nextNode = $node->nextSibling;
            while ($nextNode !== null) {
                if ($nextNode->nodeType === \XML_TEXT_NODE) {
                    $nextNode = $nextNode->nextSibling;
                    continue;
                }
                \assert($nextNode instanceof \DOMElement);

                if (
                    $nextNode->nodeName === 'woltlab-metacode-marker'
                    && $nextNode->getAttribute('data-uuid') === $uuid
                ) {
                    break;
                }

                if ($nextNode->nodeName === 'woltlab-metacode-marker') {
                    $nextNode = $nextNode->nextSibling;
                    continue;
                }

                $nextNode = $nextNode->nextSibling;
            }

            if ($nextNode === null) {
                continue;
            }

            $text = '';
            $currentNode = $node->nextSibling;
            while ($currentNode !== $nextNode) {
                $nodes[] = $currentNode;

                $text .= $currentNode->textContent;
                $currentNode = $currentNode->nextSibling;
            }

            if ($node->hasAttribute('data-attributes')) {
                $attributes = JSON::decode(\base64_decode($node->getAttribute('data-attributes')));
            } else {
                $attributes = [];
            }
            $attributes[$attributeNo] = $text;
            $node->setAttribute('data-attributes', \base64_encode(JSON::encode($attributes)));
        }
        foreach ($nodes as $node) {
            $node->parentNode?->removeChild($node);
        }
    }

    private function convertBBCodeToMetacodeMarker(\DOMNode $node): void
    {
        if (\in_array($node->nodeName, DomBBCodeParser::$codeTagNames)) {
            // don't parse bbcode inside code tags
            return;
        }

        if ($node->nodeType === \XML_TEXT_NODE) {
            \assert($node instanceof \DOMText);
            $this->parseNode($node);
        } else {
            foreach ($node->childNodes as $child) {
                $this->convertBBCodeToMetacodeMarker($child);
            }
        }
    }

    private function parseNode(\DOMText $node): void
    {
        /** @see BBCodeParser::buildTagArray() */
        // build tag pattern
        $validTags = \implode('|', \array_keys(BBCodeCache::getInstance()->getBBCodes()));
        $pattern = '~(\[(?:/(?:' . $validTags . ')|(?:' . $validTags . ')
			(?:=
				(?:\'[^\'\\\\]*(?:\\\\.[^\'\\\\]*)*\'|[^,\]]*)
				(?:,(?:\'[^\'\\\\]*(?:\\\\.[^\'\\\\]*)*\'|[^,\]]*))*
			)?)\])~ix';

        // Get the bbcode tags and the text inbetween, every odd element is a tag.
        $segments = \preg_split($pattern, $node->textContent, flags: \PREG_SPLIT_DELIM_CAPTURE);
        if ($segments === false) {
            return;
        }

        $text = '';
        foreach ($segments as $i => $segment) {
            $metacodeMarker = $i % 2 === 1 ? $this->createMetacodeMarker($segment) : null;
            if ($metacodeMarker === null) {
                $text .= $segment;

                continue;
            }

            $node->parentNode->insertBefore($this->document->createTextNode($text), $node);
            $node->parentNode->insertBefore($metacodeMarker, $node);
            $text = '';

            $this->bbcodesByAppearance[] = $metacodeMarker;
        }

        // The existing node holds the text that follows the last tag.
        if (\count($segments) > 1) {
            $node->data = $text;
        }
    }

    private function createMetacodeMarker(string $bbcodeTag): ?\DOMElement
    {
        $attributes = [];
        if (\mb_substr($bbcodeTag, 1, 1) == '/') {
            // closing tag
            $name = \mb_strtolower(\mb_substr($bbcodeTag, 2, \mb_strlen($bbcodeTag) - 3));
            $isClosingTag = true;
        } else {
            // opening tag
            // split tag and attributes
            \preg_match("!^\\[([a-z0-9]+)=?(.*)]$!si", $bbcodeTag, $match);
            $name = \mb_strtolower($match[1]);

            // build attributes
            if (!empty($match[2])) {
                $attributes = BBCodeParser::getInstance()->buildTagAttributes($match[2]);
            }
            $isClosingTag = false;
        }

        $bbcode = BBCodeCache::getInstance()->getBBCodeByTag($name);
        if ($bbcode === null) {
            return null;
        }

        $metacodeMarker = $this->document->createElement('woltlab-metacode-marker');
        $metacodeMarker->setAttribute('data-source', \base64_encode($bbcodeTag));
        $metacodeMarker->setAttribute('data-name', $name);

        if (!$isClosingTag) {
            // @phpstan-ignore argument.type
            if (!HtmlBBCodeParser::getInstance()->isValidTag(['name' => $name, 'attributes' => $attributes])) {
                return null;
            }

            $uuid = StringUtil::getUUID();
            $metacodeMarker->setAttribute('data-uuid', $uuid);

            foreach ($bbcode->getAttributes() as $attribute) {
                if ($attribute->useText && !isset($attributes[$attribute->attributeNo])) {
                    $metacodeMarker->setAttribute('data-use-text', (string)$attribute->attributeNo);
                    $this->useTextNodes[] = [
                        'uuid' => $uuid,
                        'metacodeMarker' => $metacodeMarker,
                        'attributeNo' => $attribute->attributeNo,
                    ];
                    break;
                }
            }

            if ($attributes !== []) {
                $metacodeMarker->setAttribute(
                    'data-attributes',
                    \base64_encode(JSON::encode(\array_map(static function ($attribute) {
                        if (\preg_match('~^([\'"])(?P<content>.*)(\1)$~', $attribute, $matches)) {
                            return $matches['content'];
                        }

                        return $attribute;
                    }, $attributes)))
                );
            }
        }

        return $metacodeMarker;
    }

    private function insertBBCode(\DOMElement $node): void
    {
        \assert($node->childNodes->length === 0);

        $node->replaceWith(\base64_decode($node->getAttribute('data-source')));
    }
}
