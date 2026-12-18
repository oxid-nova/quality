<?php

declare(strict_types=1);

namespace OxidNova\Quality;

/**
 * The test suites that the PHPUnit configuration of a package defines.
 */
final readonly class TestSuites
{
    /** PHPUnit reads the first file of this list that the package has. */
    private const array CONFIGURATION_FILES = ['phpunit.xml', 'phpunit.xml.dist'];

    public function __construct(private string $root)
    {
    }

    public function defines(string $name): bool
    {
        foreach (self::CONFIGURATION_FILES as $file) {
            if (is_file($this->root . '/' . $file)) {
                return in_array($name, $this->namesIn($this->root . '/' . $file), true);
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function namesIn(string $file): array
    {
        $configuration = simplexml_load_string((string) file_get_contents($file));
        $names = $configuration === false ? [] : ($configuration->xpath('//testsuite/@name') ?? []);

        return array_values(array_map(strval(...), $names));
    }
}
