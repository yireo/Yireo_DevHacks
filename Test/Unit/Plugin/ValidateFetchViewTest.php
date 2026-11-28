<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Unit\Plugin;

use InvalidArgumentException;
use Magento\Framework\App\State;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\DevHacks\Plugin\ValidateFetchView;

class ValidateFetchViewTest extends TestCase
{
    public function testThrowsOnEmptyFileNameInDeveloperMode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->getPlugin(State::MODE_DEVELOPER)->beforeFetchView($this->getBlock(), '');
    }

    public function testPassesEmptyFileNameInProductionMode(): void
    {
        $result = $this->getPlugin(State::MODE_PRODUCTION)->beforeFetchView($this->getBlock(), '');
        $this->assertSame([''], $result);
    }

    public function testPassesEmptyFileNameInDefaultMode(): void
    {
        $result = $this->getPlugin(State::MODE_DEFAULT)->beforeFetchView($this->getBlock(), '');
        $this->assertSame([''], $result);
    }

    public function testPassesFileNameInDeveloperMode(): void
    {
        $result = $this->getPlugin(State::MODE_DEVELOPER)->beforeFetchView($this->getBlock(), '/tmp/foo.phtml');
        $this->assertSame(['/tmp/foo.phtml'], $result);
    }

    public function testThrowsOnFalseFileNameInDeveloperMode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->getPlugin(State::MODE_DEVELOPER)->beforeFetchView($this->getBlock(), false);
    }

    public function testPassesFalseFileNameInProductionMode(): void
    {
        $result = $this->getPlugin(State::MODE_PRODUCTION)->beforeFetchView($this->getBlock(), false);
        $this->assertSame([false], $result);
    }

    public function testExceptionMessageMentionsBlockAndTemplate(): void
    {
        $block = $this->getBlock();
        $block->method('getNameInLayout')->willReturn('foo.bar');
        $block->method('getTemplate')->willReturn('Foo_Bar::missing.phtml');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Block "foo.bar" with template "Foo_Bar::missing.phtml" has no template file');
        $this->getPlugin(State::MODE_DEVELOPER)->beforeFetchView($block, '');
    }

    private function getPlugin(string $mode): ValidateFetchView
    {
        $appState = $this->createMock(State::class);
        $appState->method('getMode')->willReturn($mode);

        return new ValidateFetchView($appState);
    }

    /**
     * @return Template&MockObject
     */
    private function getBlock(): Template
    {
        return $this->createMock(Template::class);
    }
}
