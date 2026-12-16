<?php

declare(strict_types=1);

namespace OxidNova\Quality\Template;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Creates the files of a new package from the repository template.
 */
final readonly class PackageTemplate
{
    public function __construct(private string $templateDirectory)
    {
    }

    public function create(PackageName $name, string $description, string $targetDirectory): void
    {
        if (file_exists($targetDirectory)) {
            throw new RuntimeException($targetDirectory . ' already exists. The template never overwrites a folder.');
        }
        $placeholders = [
            '{{package}}' => $name->value,
            '{{description}}' => $description,
            '{{namespace_json}}' => str_replace('\\', '\\\\', $name->namespace()),
            '{{namespace}}' => $name->namespace(),
        ];
        foreach ($this->templateFiles() as $file) {
            $target = $targetDirectory . substr($file->getPathname(), strlen($this->templateDirectory));
            $this->write($target, strtr((string) file_get_contents($file->getPathname()), $placeholders));
            chmod($target, $file->getPerms());
        }
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private function templateFiles(): iterable
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->templateDirectory, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && $file->isFile()) {
                yield $file;
            }
        }
    }

    private function write(string $file, string $content): void
    {
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0777, true)) {
            throw new RuntimeException('Cannot create ' . $directory);
        }
        if (file_put_contents($file, $content) === false) {
            throw new RuntimeException('Cannot write ' . $file);
        }
    }
}
