<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Other\Agreements;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class AgreementContent implements ArgumentInterface
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'ul', 'ol', 'li', 'strong', 'em', 'b', 'i', 'u', 'a', 'span', 'div', 'blockquote',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    public function __construct(
        private readonly Escaper $escaper
    ) {
    }

    public function sanitizeHtml(string $content): string
    {
        $previous = libxml_use_internal_errors(true);
        try {
            return (string)$this->escaper->escapeHtml($content, self::ALLOWED_TAGS);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
