<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Integration\Plugin;

use InvalidArgumentException;
use Magento\Framework\App\State;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea frontend
 */
class ValidateFetchViewTest extends TestCase
{
    protected function setUp(): void
    {
        $mode = Bootstrap::getObjectManager()->get(State::class)->getMode();
        if ($mode !== State::MODE_DEVELOPER) {
            $this->markTestSkipped('The plugin only throws in developer mode, current mode is ' . $mode);
        }
    }

    public function testIfBlockWithMissingTemplateFileThrowsException(): void
    {
        $block = $this->createBlock('devhacks_test_missing', 'Yireo_DevHacks::missing.phtml');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Block "devhacks_test_missing" with template "Yireo_DevHacks::missing.phtml" has no template file'
        );
        $block->toHtml();
    }

    public function testIfBlockWithoutTemplateRendersNothing(): void
    {
        $block = $this->createBlock('devhacks_test_empty', '');
        $this->assertSame('', $block->toHtml());
    }

    public function testIfBlockWithValidTemplateIsRendered(): void
    {
        $block = $this->createBlock('devhacks_test_valid', 'Magento_Theme::html/skip.phtml');
        $block->setData('target', 'devhacks-target');
        $block->setData('label', 'DevHacks label');

        $html = $block->toHtml();
        $this->assertStringContainsString('href="#devhacks-target"', $html);
        $this->assertStringContainsString('DevHacks label', $html);
    }

    private function createBlock(string $name, string $template): Template
    {
        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        $block = $layout->createBlock(Template::class, $name);
        $block->setTemplate($template);

        return $block;
    }
}
