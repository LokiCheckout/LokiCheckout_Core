<?php declare(strict_types=1);

namespace LokiCheckout\Core\Plugin;

use Magento\Framework\View\Element\Template;
use Yireo\CspUtilities\Util\ReplaceInlineScripts;

/**
 * Every script in the output of a processed block is trusted, so only blocks rendering a static
 * script template (`<Module>::script/...`) are processed. Scripts in content blocks (which may
 * include admin-supplied or child HTML) never receive a nonce or hash.
 */
class AddCspInlineScriptsPlugin
{
    private const SCRIPT_TEMPLATE_PATTERN = '#^[A-Za-z0-9]+_[A-Za-z0-9]+::script/#';

    private readonly ReplaceInlineScripts $replaceInlineScripts;

    public function __construct(
        ReplaceInlineScripts $replaceInlineScripts
    ) {
        $this->replaceInlineScripts = $replaceInlineScripts;
    }

    public function afterToHtml(Template $block, $html): string
    {
        if (false === str_starts_with((string)$block->getNameInLayout(), 'loki')) {
            return (string)$html;
        }

        if (false === (bool)preg_match(self::SCRIPT_TEMPLATE_PATTERN, (string)$block->getTemplate())) {
            return (string)$html;
        }

        return $this->replaceInlineScripts->replace((string)$html);
    }
}
