<?php declare(strict_types=1);

namespace Yireo\DevHacks\Test\Integration;

use Magento\Framework\Filesystem\Directory\PathValidator;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ValidateInvalidPathTest extends TestCase
{
    public function testIfPathTraversalIsAllowedByHackedPathValidator(): void
    {
        $originalFile = (string)(new ReflectionClass(PathValidator::class))->getFileName();
        $hackFile = dirname(__DIR__, 2) . '/Copy/PathValidator.php';
        if (file_get_contents($originalFile) !== file_get_contents($hackFile)) {
            $this->markTestSkipped('The core PathValidator is not hacked: Run bin/magento yireo_devhacks:copy_hacks');
        }

        $pathValidator = Bootstrap::getObjectManager()->get(PathValidator::class);
        $pathValidator->validate(sys_get_temp_dir(), '../../../../etc/passwd');
        $this->addToAssertionCount(1);
    }
}
