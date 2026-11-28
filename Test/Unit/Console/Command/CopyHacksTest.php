<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DevHacks\Console\Command\CopyHacks;

class CopyHacksTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/yireo-devhacks-' . uniqid();
        mkdir($this->tmpDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tmpDir . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->tmpDir);
    }

    public function testNameAndDescription(): void
    {
        $command = new CopyHacks();
        $this->assertSame('yireo_devhacks:copy_hacks', $command->getName());
        $this->assertSame('Copy some hacks', $command->getDescription());
    }

    public function testCopiesHackFileOverOriginalFile(): void
    {
        $target = $this->createTargetFile('Validator.php');
        $tester = $this->runCommand(['TemplateFileValidator.php' => $target]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileEquals($this->getHackFile('TemplateFileValidator.php'), $target);
        $this->assertSame('', $tester->getDisplay());
    }

    public function testFailsWhenOriginalFileDoesNotExist(): void
    {
        $target = $this->tmpDir . '/missing.php';
        $tester = $this->runCommand(['TemplateFileValidator.php' => $target]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Original file does not exist: ' . $target, $tester->getDisplay());
        $this->assertFileDoesNotExist($target);
    }

    public function testFailsWhenOriginalPathIsDirectory(): void
    {
        $tester = $this->runCommand(['TemplateFileValidator.php' => $this->tmpDir]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Original file does not exist', $tester->getDisplay());
    }

    public function testFailsWhenHackFileDoesNotExist(): void
    {
        $target = $this->createTargetFile('Original.php');
        $tester = $this->runCommand(['NonExistingHack.php' => $target]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Hack file does not exist', $tester->getDisplay());
        $this->assertStringEqualsFile($target, 'original');
    }

    public function testContinuesCopyingAfterFailure(): void
    {
        $target = $this->createTargetFile('Validator.php');
        $tester = $this->runCommand([
            'NonExistingHack.php' => $this->createTargetFile('Original.php'),
            'TemplateFileValidator.php' => $target,
        ]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileEquals($this->getHackFile('TemplateFileValidator.php'), $target);
    }

    public function testResolvesOriginalFileOfClassName(): void
    {
        $tester = $this->runCommand(['NonExistingHack.php' => TestCase::class]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Hack file does not exist', $tester->getDisplay());
        $this->assertStringNotContainsString('Original file does not exist', $tester->getDisplay());
    }

    private function runCommand(array $copies): CommandTester
    {
        $tester = new CommandTester(new CopyHacks($copies));
        $tester->execute([]);

        return $tester;
    }

    private function createTargetFile(string $name): string
    {
        $file = $this->tmpDir . '/' . $name;
        file_put_contents($file, 'original');

        return $file;
    }

    private function getHackFile(string $name): string
    {
        return dirname(__DIR__, 4) . '/Copy/' . $name;
    }
}
