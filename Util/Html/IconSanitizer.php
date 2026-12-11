<?php declare(strict_types=1);

namespace LokiCheckout\Core\Util\Html;

use DOMAttr;
use DOMCdataSection;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

class IconSanitizer
{
    private const ROOT_ID = 'loki-icon-sanitizer-root';

    private const ALLOWED_NAMESPACES = [
        '',
        'http://www.w3.org/2000/svg',
        'http://www.w3.org/1999/xhtml',
    ];

    private const NON_VOID_HTML_ELEMENTS = ['span', 'div', 'picture'];

    private const ALLOWED_ELEMENTS = [
        'img', 'span', 'div', 'picture', 'source',
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'metadata', 'switch', 'style',
        'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect',
        'text', 'tspan', 'textpath', 'image', 'marker', 'pattern', 'clippath', 'mask',
        'lineargradient', 'radialgradient', 'stop', 'filter',
        'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'feconvolvematrix',
        'fediffuselighting', 'fedisplacementmap', 'fedistantlight', 'fedropshadow', 'feflood',
        'fefunca', 'fefuncb', 'fefuncg', 'fefuncr', 'fegaussianblur', 'femerge', 'femergenode',
        'femorphology', 'feoffset', 'fepointlight', 'fespecularlighting', 'fespotlight', 'fetile',
        'feturbulence', 'animate', 'animatetransform', 'animatemotion', 'mpath', 'set',
    ];

    private const ANIMATABLE_ATTRIBUTES = [
        'transform', 'opacity', 'fill', 'fill-opacity', 'stroke', 'stroke-opacity', 'stroke-width',
        'stroke-dasharray', 'stroke-dashoffset', 'r', 'rx', 'ry', 'cx', 'cy', 'x', 'y', 'width', 'height',
        'd', 'points', 'offset', 'stop-color', 'stop-opacity', 'visibility', 'display',
    ];

    private const URL_ATTRIBUTES = ['href', 'xlink:href', 'src'];

    private const SAFE_DATA_URL_PATTERN = '#^data:image/(png|gif|jpe?g|webp|avif|svg\+xml)[;,]#';

    private const UNSAFE_CSS_PATTERN = '/javascript:|vbscript:|expression\(|@import|behavior:|-moz-binding/';

    public function sanitize(string $html): string
    {
        $html = trim($html, " \f\n\r\t\v\x00");
        if ($html === '') {
            return '';
        }

        $previousUseErrors = libxml_use_internal_errors(true);
        $root = $this->loadXml($html);
        $isXml = $root instanceof DOMElement;
        if (false === $isXml) {
            $root = $this->loadHtml($html);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        if (false === $root instanceof DOMElement || null === $root->ownerDocument) {
            return '';
        }

        $this->sanitizeChildren($root);

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $childNode) {
            $output .= $isXml
                ? $root->ownerDocument->saveXML($childNode)
                : $root->ownerDocument->saveHTML($childNode);
        }

        return trim($output, " \f\n\r\t\v\x00");
    }

    private function loadXml(string $html): ?DOMElement
    {
        $html = (string)preg_replace(['/^<\?xml[^>]*\?>\s*/i', '/^<!DOCTYPE[^\[>]*>\s*/i'], '', $html);
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $html)) {
            return null;
        }

        $document = new DOMDocument();
        if (false === $document->loadXML('<root>' . $html . '</root>', LIBXML_NONET)) {
            return null;
        }

        return $document->documentElement;
    }

    private function loadHtml(string $html): ?DOMElement
    {
        $document = new DOMDocument();
        $wrappedHtml = '<?xml encoding="UTF-8"?><html><body><div id="' . self::ROOT_ID . '">'
            . $html . '</div></body></html>';
        if (false === $document->loadHTML($wrappedHtml, LIBXML_NONET)) {
            return null;
        }

        return $document->getElementById(self::ROOT_ID);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $childNode) {
            if ($childNode instanceof DOMElement) {
                $this->sanitizeElement($childNode);
                continue;
            }

            if ($childNode instanceof DOMText || $childNode instanceof DOMCdataSection) {
                continue;
            }

            $parent->removeChild($childNode);
        }
    }

    private function sanitizeElement(DOMElement $element): void
    {
        if (false === $this->isAllowedElement($element)) {
            $element->parentNode?->removeChild($element);
            return;
        }

        foreach (iterator_to_array($element->attributes ?? []) as $attribute) {
            if ($attribute instanceof DOMAttr && false === $this->isAllowedAttribute($attribute)) {
                $element->removeAttributeNode($attribute);
            }
        }

        $this->sanitizeChildren($element);

        $elementName = strtolower($element->localName ?? '');
        if ($elementName === 'style' && preg_match(self::UNSAFE_CSS_PATTERN, $this->normalize($element->textContent))) {
            $element->parentNode?->removeChild($element);
            return;
        }

        if (false === $element->hasChildNodes() && in_array($elementName, self::NON_VOID_HTML_ELEMENTS, true)) {
            $element->appendChild(new DOMText(''));
        }
    }

    private function isAllowedElement(DOMElement $element): bool
    {
        if ((string)$element->prefix !== '') {
            return false;
        }

        if (false === in_array((string)$element->namespaceURI, self::ALLOWED_NAMESPACES, true)) {
            return false;
        }

        return in_array(strtolower((string)$element->localName), self::ALLOWED_ELEMENTS, true);
    }

    private function isAllowedAttribute(DOMAttr $attribute): bool
    {
        $name = strtolower($attribute->nodeName);
        if (!preg_match('/^[a-z][a-z0-9_.:-]*$/', $name)) {
            return false;
        }

        if (str_starts_with($name, 'on')) {
            return false;
        }

        if (str_starts_with($name, 'x-') && $name !== 'x-ignore') {
            return false;
        }

        if (in_array($name, ['srcset', 'formaction', 'action'], true)) {
            return false;
        }

        if ($name === 'attributename') {
            return in_array($this->normalize($attribute->value), self::ANIMATABLE_ATTRIBUTES, true);
        }

        if (in_array($name, self::URL_ATTRIBUTES, true)) {
            return $this->isSafeUrl($attribute->value);
        }

        if ($name === 'style') {
            return !preg_match(self::UNSAFE_CSS_PATTERN, $this->normalize($attribute->value));
        }

        return true;
    }

    private function isSafeUrl(string $url): bool
    {
        $url = $this->normalize($url);
        if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, '/')) {
            return true;
        }

        if (preg_match(self::SAFE_DATA_URL_PATTERN, $url)) {
            return true;
        }

        if (!preg_match('#^([a-z][a-z0-9+.-]*):#', $url, $matches)) {
            return true;
        }

        return in_array($matches[1], ['http', 'https'], true);
    }

    private function normalize(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return strtolower((string)preg_replace('/[\x00-\x20]+/', '', $value));
    }
}
