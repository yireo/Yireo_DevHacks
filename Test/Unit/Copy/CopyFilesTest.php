<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Unit\Copy;

use Magento\Framework\Filesystem\Directory\PathValidatorInterface;
use Magento\Framework\Filesystem\Driver\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class CopyFilesTest extends TestCase
{
    private const HACKED_NAMESPACE = 'Yireo\DevHacks\Test\Unit\Copy\Hacked';

    private const IMPORTS = [
        'PathValidator.php' => [PathValidatorInterface::class],
    ];

    /**
     * @dataProvider getCopies
     */
    #[DataProvider('getCopies')]
    public function testHackFileDeclaresOriginalClass(string $hackFile, string $originalClass): void
    {
        $this->assertFileExists($this->getHackFile($hackFile));

        $source = (string)file_get_contents($this->getHackFile($hackFile));
        $namespace = substr($originalClass, 0, (int)strrpos($originalClass, '\\'));
        $shortName = substr($originalClass, (int)strrpos($originalClass, '\\') + 1);

        $this->assertMatchesRegularExpression('/^namespace ' . preg_quote($namespace, '/') . ';$/m', $source);
        $this->assertMatchesRegularExpression('/^class ' . $shortName . '\b/m', $source);
    }

    /**
     * @dataProvider getCopies
     */
    #[DataProvider('getCopies')]
    public function testHackFileHasPublicMethodsOfOriginalClass(string $hackFile, string $originalClass): void
    {
        $hackedClass = $this->loadHackedClass($hackFile, $originalClass);

        $this->assertSame(
            $this->getPublicMethods($originalClass),
            $this->getPublicMethods($hackedClass)
        );
    }

    public function testPathValidatorAllowsPathTraversal(): void
    {
        $class = $this->loadHackedClass(
            'PathValidator.php',
            'Magento\Framework\Filesystem\Directory\PathValidator'
        );

        $pathValidator = new $class(new File());
        $this->assertInstanceOf(PathValidatorInterface::class, $pathValidator);

        $pathValidator->validate('/var/www/magento/var', '../../../../etc/passwd');
        $pathValidator->validate('/var/www/magento/var', '/etc/passwd', null, true);
        $this->addToAssertionCount(2);
    }

    public function testTemplateFileValidatorAcceptsAnyFile(): void
    {
        $class = $this->loadHackedClass(
            'TemplateFileValidator.php',
            'Magento\Framework\View\Element\Template\File\Validator'
        );

        $validator = new $class();
        $this->assertTrue($validator->isValid('/etc/passwd'));
        $this->assertTrue($validator->isValid(__FILE__));
    }

    public function testFileDriverReturnsYireoGitPathsAsAbsolutePath(): void
    {
        $class = $this->loadHackedClass('File.php', File::class);
        $driver = new $class();

        $this->assertSame('/data/git/yireo/foo/bar.phtml', $driver->getAbsolutePath('/var/www/', '/data/git/yireo/foo/bar.phtml'));
        $this->assertSame('/var/www/foo/bar.phtml', $driver->getAbsolutePath('/var/www/', 'foo/bar.phtml'));
        $this->assertSame('/var/www/foo/bar.phtml', $driver->getAbsolutePath('/var/www/', '/var/www/foo/bar.phtml'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function getCopies(): array
    {
        $diXml = simplexml_load_file(dirname(__DIR__, 3) . '/etc/di.xml');
        $items = $diXml->xpath('//type[@name="Yireo\DevHacks\Console\Command\CopyHacks"]//argument[@name="copies"]/item');

        $copies = [];
        foreach ($items as $item) {
            $copies[(string)$item['name']] = [(string)$item['name'], (string)$item];
        }

        return $copies;
    }

    public function testDiXmlListsAllHackFiles(): void
    {
        $hackFiles = array_map('basename', glob(dirname(__DIR__, 3) . '/Copy/*.php') ?: []);
        sort($hackFiles);

        $configuredFiles = array_keys(self::getCopies());
        sort($configuredFiles);

        $this->assertSame($hackFiles, $configuredFiles);
    }

    /**
     * Load the hack file under another namespace, so the original class stays untouched
     */
    private function loadHackedClass(string $hackFile, string $originalClass): string
    {
        $shortName = substr($originalClass, (int)strrpos($originalClass, '\\') + 1);
        $namespace = self::HACKED_NAMESPACE . '\\' . pathinfo($hackFile, PATHINFO_FILENAME);
        $hackedClass = $namespace . '\\' . $shortName;
        if (class_exists($hackedClass, false)) {
            return $hackedClass;
        }

        $originalNamespace = substr($originalClass, 0, (int)strrpos($originalClass, '\\'));
        $imports = self::IMPORTS[$hackFile] ?? [];
        $useStatements = implode('', array_map(fn (string $import) => "\nuse " . $import . ';', $imports));
        $source = str_replace(
            'namespace ' . $originalNamespace . ';',
            'namespace ' . $namespace . ';' . $useStatements,
            (string)file_get_contents($this->getHackFile($hackFile))
        );

        $tmpFile = sys_get_temp_dir() . '/yireo-devhacks-' . md5($hackedClass . uniqid()) . '.php';
        file_put_contents($tmpFile, $source);
        require $tmpFile;
        unlink($tmpFile);

        $this->assertTrue(class_exists($hackedClass, false), 'Hacked class ' . $hackedClass . ' is loaded');

        return $hackedClass;
    }

    /**
     * @return string[]
     */
    private function getPublicMethods(string $className): array
    {
        $methods = array_map(
            fn (ReflectionMethod $method) => $method->getName(),
            (new ReflectionClass($className))->getMethods(ReflectionMethod::IS_PUBLIC)
        );
        $methods = array_values(array_diff($methods, ['__construct']));
        sort($methods);

        return $methods;
    }

    private function getHackFile(string $hackFile): string
    {
        return dirname(__DIR__, 3) . '/Copy/' . $hackFile;
    }
}
