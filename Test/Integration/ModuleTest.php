<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Integration;

use Magento\Deploy\Service\MinifyTemplates as OriginalMinifyTemplates;
use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\View\Element\Template;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Interception\PluginList;
use PHPUnit\Framework\TestCase;
use Yireo\DevHacks\Console\Command\CopyHacks;
use Yireo\DevHacks\Plugin\ValidateFetchView;
use Yireo\DevHacks\Service\MinifyTemplates;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertPreferenceOf;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use AssertInterceptorPluginIsRegistered;
    use AssertPreferenceOf;

    public function testIfModuleIsEnabled(): void
    {
        $this->assertModuleIsEnabled('Yireo_DevHacks');
        $this->assertModuleIsRegistered('Yireo_DevHacks');
    }

    public function testIfMinifyTemplatesPreferenceIsActive(): void
    {
        $this->assertPreferenceOf(MinifyTemplates::class, OriginalMinifyTemplates::class);
    }

    /**
     * @magentoAppArea frontend
     */
    public function testIfValidateFetchViewPluginIsRegistered(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            Template::class,
            ValidateFetchView::class,
            'ValidateFetchView'
        );
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testIfValidateFetchViewPluginIsNotRegisteredInAdminhtml(): void
    {
        $pluginInfo = Bootstrap::getObjectManager()->get(PluginList::class)->get(Template::class, []);
        $this->assertArrayNotHasKey('ValidateFetchView', $pluginInfo);
    }

    public function testIfCopyHacksCommandIsRegistered(): void
    {
        $commands = Bootstrap::getObjectManager()->get(CommandListInterface::class)->getCommands();
        $this->assertArrayHasKey('yireo_devhacks_copy_hacks', $commands);
        $this->assertInstanceOf(CopyHacks::class, $commands['yireo_devhacks_copy_hacks']);
    }
}
