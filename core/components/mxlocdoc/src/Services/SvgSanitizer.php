<?php
namespace MxLocDoc\Services;

/**
 * Removes everything active from an SVG picture and keeps the drawing.
 *
 * @package mxlocdoc
 */
class SvgSanitizer
{
    const SVG_NAMESPACE = 'http://www.w3.org/2000/svg';

    protected $elements = array(
        'script', 'foreignobject', 'iframe', 'object', 'embed', 'handler', 'listener', 'audio', 'video', 'canvas',
    );

    protected $animations = array('animate', 'set', 'animatetransform', 'animatemotion', 'animatecolor');

    /**
     * @param string $content
     * @return string|false false when the picture cannot be read safely
     */
    public function clean($content)
    {
        $content = (string)$content;
        if (!class_exists('DOMDocument') || !$this->isReadable($content)) {
            return false;
        }

        $options = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING;
        if (stripos($content, '<!ENTITY') !== false) {
            // Only plain text constants are left here, see isReadable().
            $options |= LIBXML_NOENT;
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $dom->loadXML($content, $options);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
            return false;
        }

        foreach (iterator_to_array($dom->childNodes) as $node) {
            if ($node !== $dom->documentElement) {
                $dom->removeChild($node);
            }
        }
        $this->cleanElement($dom->documentElement);

        return $dom->saveXML($dom->documentElement);
    }

    /**
     * Encodings that hide markup from the checks below and entities that load
     * files or expand each other are refused before parsing.
     */
    protected function isReadable($content)
    {
        if (strpos($content, "\0") !== false) {
            return false;
        }
        if (preg_match('/^\s*(?:\xEF\xBB\xBF)?<\?xml[^>]*encoding\s*=\s*["\']([^"\']+)/i', $content, $match)
            && !preg_match('/^(utf-8|us-ascii|iso-8859-\d+|windows-125\d)$/i', $match[1])
        ) {
            return false;
        }

        preg_match_all('/<!ENTITY\b[^>]*>?/i', $content, $entities);
        foreach ($entities[0] as $entity) {
            if (!preg_match('/^<!ENTITY\s+[\w:.-]+\s+("[^"&%<]*"|\'[^\'&%<]*\')\s*>$/', $entity)) {
                return false;
            }
        }

        return true;
    }

    protected function cleanElement(\DOMElement $element)
    {
        foreach (iterator_to_array($element->attributes, false) as $attribute) {
            if (!$this->isSafeAttribute($attribute)) {
                $element->removeAttributeNode($attribute);
            }
        }

        foreach (iterator_to_array($element->childNodes) as $node) {
            if ($node instanceof \DOMElement) {
                if ($this->isSafeElement($node)) {
                    $this->cleanElement($node);
                    continue;
                }
            } elseif ($node instanceof \DOMCharacterData && !$node instanceof \DOMComment) {
                continue;
            }
            $element->removeChild($node);
        }
    }

    protected function isSafeElement(\DOMElement $element)
    {
        if ($element->namespaceURI !== null && $element->namespaceURI !== self::SVG_NAMESPACE) {
            return false;
        }

        $name = strtolower($element->localName);
        if (in_array($name, $this->animations, true)) {
            $target = strtolower(preg_replace('/^.*:/', '', trim($element->getAttribute('attributeName'))));

            return $target !== 'href' && strpos($target, 'on') !== 0;
        }

        return !in_array($name, $this->elements, true);
    }

    protected function isSafeAttribute(\DOMAttr $attribute)
    {
        $name = strtolower($attribute->localName);
        if (strpos($name, 'on') === 0) {
            return false;
        }

        // Browsers ignore control characters and spaces inside the scheme.
        $value = strtolower(preg_replace('/[\x00-\x20]+/', '', $attribute->value));
        if ($name === 'href' || $name === 'src') {
            return strpos($value, '#') === 0
                || preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $value) === 1;
        }

        return strpos($value, 'javascript:') === false && strpos($value, 'vbscript:') === false;
    }
}
