<?php

declare(strict_types=1);

namespace OxidNova\Quality;

use JsonException;
use RuntimeException;

/**
 * The package under the gate, and the Composer bin directory that holds the tools.
 */
final readonly class Project
{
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
     * @return list<string> the given directories that exist in the package
     */
    public function directories(string ...$names): array
    {
        return array_values(array_filter($names, fn (string $name): bool => is_dir($this->root . '/' . $name)));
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
}
