<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Integration\Console\Command;

use Magento\Framework\Filesystem\Directory\PathValidator;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\View\Element\Template\File\Validator as TemplateFileValidator;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DevHacks\Console\Command\CopyHacks;

class CopyHacksTest extends TestCase
{
    private string $targetFile = '';

    protected function tearDown(): void
    {
        if ($this->targetFile && is_file($this->targetFile)) {
            unlink($this->targetFile);
        }
    }

    public function testIfDefaultCopiesAreConfigured(): void
    {
        $command = Bootstrap::getObjectManager()->create(CopyHacks::class);
        $copies = (new ReflectionProperty(CopyHacks::class, 'copies'))->getValue($command);

        $this->assertSame([
            'PathValidator.php' => PathValidator::class,
            'TemplateFileValidator.php' => TemplateFileValidator::class,
            'File.php' => File::class,
        ], $copies);
    }

    public function testIfCommandCopiesHackFile(): void
    {
        $this->targetFile = (string)tempnam(sys_get_temp_dir(), 'yireo-devhacks-');
        $command = Bootstrap::getObjectManager()->create(CopyHacks::class, [
            'copies' => ['TemplateFileValidator.php' => $this->targetFile],
        ]);

        $tester = new CommandTester($command);
        $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileEquals(dirname(__DIR__, 4) . '/Copy/TemplateFileValidator.php', $this->targetFile);
    }

    public function testIfCommandFailsForMissingHackFile(): void
    {
        $this->targetFile = (string)tempnam(sys_get_temp_dir(), 'yireo-devhacks-');
        $command = Bootstrap::getObjectManager()->create(CopyHacks::class, [
            'copies' => ['NonExistingHack.php' => $this->targetFile],
        ]);

        $tester = new CommandTester($command);
        $tester->execute([]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Hack file does not exist', $tester->getDisplay());
    }
}
