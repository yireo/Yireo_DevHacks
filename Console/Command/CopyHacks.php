<?php declare(strict_types=1);

namespace Yireo\DevHacks\Console\Command;

use ReflectionClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CopyHacks extends Command
{
    /**
     * @param array<string, string> $copies Hack file in Copy/ => original class name or original file path
     * @param string|null $name
     */
    public function __construct(
        private readonly array $copies = [],
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setName('yireo_devhacks:copy_hacks')
            ->setDescription('Copy some hacks');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $copyDir = dirname(__DIR__, 2) . '/Copy';
        $result = Command::SUCCESS;

        foreach ($this->copies as $copyFile => $original) {
            $originalFile = $this->getOriginalFile($original);
            if (!is_file($originalFile)) {
                $output->writeln('<error>Original file does not exist: ' . $originalFile . '</error>');
                $result = Command::FAILURE;
                continue;
            }

            $copyFile = $copyDir . '/' . $copyFile;
            if (!is_file($copyFile)) {
                $output->writeln('<error>Hack file does not exist: ' . $copyFile . '</error>');
                $result = Command::FAILURE;
                continue;
            }

            if (!copy($copyFile, $originalFile)) {
                $output->writeln('<error>Failed to copy ' . $copyFile . ' to ' . $originalFile . '</error>');
                $result = Command::FAILURE;
            }
        }

        return $result;
    }

    private function getOriginalFile(string $original): string
    {
        if (class_exists($original)) {
            return (string)(new ReflectionClass($original))->getFileName();
        }

        return $original;
    }
}
