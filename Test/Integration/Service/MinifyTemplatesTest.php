<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Integration\Service;

use Magento\Deploy\Service\MinifyTemplates as OriginalMinifyTemplates;
use Magento\Framework\App\State;
use Magento\Framework\View\Template\Html\MinifierInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\DevHacks\Service\MinifyTemplates;

class MinifyTemplatesTest extends TestCase
{
    public function testIfOriginalServiceResolvesToDevHacksService(): void
    {
        $service = Bootstrap::getObjectManager()->create(OriginalMinifyTemplates::class);
        $this->assertInstanceOf(MinifyTemplates::class, $service);
    }

    public function testIfNoTemplatesAreMinifiedInDeveloperMode(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $minifier = $this->createMock(MinifierInterface::class);
        $minifier->expects($this->never())->method('minify');

        $service = $objectManager->create(OriginalMinifyTemplates::class, [
            'htmlMinifier' => $minifier,
            'appState' => $objectManager->create(State::class, ['mode' => State::MODE_DEVELOPER]),
        ]);

        $this->assertSame(0, $service->minifyTemplates());
    }
}
