<?php

declare(strict_types=1);

namespace OxidNova\Quality;

use FilesystemIterator;
use Generator;
use JsonException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * The package under the gate, and the Composer bin directory that holds the tools.
 */
final readonly class Project
{
    private const array CODE_DIRECTORIES = ['src', 'tests', 'config', 'public'];

    public function __construct(public string $root, private string $binDir)
    {
    }

    public function tool(string $name): string
    {
        return $this->binDir . '/' . $name;
    }

    public function autoloadFile(): string
    {
        return dirname($this->binDir) . '/autoload.php';
    }

    public function vendorPath(string $relative): string
    {
        return dirname($this->binDir) . '/' . $relative;
    }

    /**
     * @return list<string> the given directories that hold PHP code; an empty directory has nothing to check
     */
    public function directories(string ...$names): array
    {
        $holdsPhp = fn (string $name): bool => $this->phpFiles($name)->valid();

        return array_values(array_filter($names, $holdsPhp));
    }

    /**
     * The PHP code of the package that ships or runs: the code directories and the entry points that
     * composer.json names under "bin". A file outside them is not a part of the package for the gate.
     *
     * @return list<string> directories and files, relative to the package
     */
    public function analysedPaths(): array
    {
        $isFile = fn (string $file): bool => is_file($this->root . '/' . $file);

        return [...$this->directories(...self::CODE_DIRECTORIES), ...array_filter($this->entryPoints(), $isFile)];
    }

    /**
     * @return Generator<string> the paths of the files of analysedPaths()
     */
    public function analysedFiles(): Generator
    {
        foreach ($this->analysedPaths() as $path) {
            if (is_file($this->root . '/' . $path)) {
                yield $this->root . '/' . $path;

                continue;
            }
            yield from $this->phpFiles($path);
        }
    }

    /**
     * @return Generator<string> the paths of the PHP files in a directory of the package
     */
    private function phpFiles(string $directory): Generator
    {
        if (!is_dir($this->root . '/' . $directory)) {
            return;
        }
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root . '/' . $directory, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
                yield $file->getPathname();
            }
        }
    }

    /**
     * @return array<mixed>
     */
    public function manifest(): array
    {
        $file = $this->root . '/composer.json';
        if (!is_file($file)) {
            throw new RuntimeException('No composer.json in ' . $this->root);
        }
        try {
            $manifest = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('composer.json is not valid JSON: ' . $exception->getMessage(), 0, $exception);
        }
        if (!is_array($manifest)) {
            throw new RuntimeException('composer.json does not hold an object.');
        }

        return $manifest;
    }

    /**
     * @return list<string> the entry point files that composer.json names under "bin"
     */
    public function entryPoints(): array
    {
        $entries = $this->manifest()['bin'] ?? [];
        if (!is_array($entries)) {
            throw new RuntimeException('"bin" in composer.json must be a list of files.');
        }

        return array_values(array_filter($entries, is_string(...)));
    }

    /**
     * A package whose classes are created by a Symfony service container names a script in
     * "extra.oxid-nova.container-dump". The script writes the container as XML to the file of its first argument.
     *
     * @return string|null the script, relative to the package; null for a package without a service container
     */
    public function containerDumpScript(): ?string
    {
        $extra = $this->manifest()['extra'] ?? null;
        $settings = is_array($extra) ? ($extra['oxid-nova'] ?? null) : null;
        $script = is_array($settings) ? ($settings['container-dump'] ?? null) : null;
        if ($script !== null && !is_string($script)) {
            throw new RuntimeException('"extra.oxid-nova.container-dump" in composer.json must be a file name.');
        }

        return $script;
    }
}
