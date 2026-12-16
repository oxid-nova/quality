<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Support;

/**
 * The files of a package that obeys every gate.
 */
final class CleanPackage
{
    /**
     * @return array<string, string>
     */
    public static function files(): array
    {
        return [
            'composer.json' => self::manifest(),
            'phpunit.xml.dist' => self::phpunitConfiguration(),
            'bin/greet' => self::entryPoint(),
            'src/Greeter.php' => self::greeter(),
            'tests/bootstrap.php' => self::bootstrap(),
            'tests/Unit/GreeterTest.php' => self::greeterTest(),
            'tests/Integration/.gitkeep' => '',
        ];
    }

    private static function manifest(): string
    {
        return <<<'JSON'
            {
                "name": "oxid-nova/domain-fixture",
                "type": "library",
                "license": "proprietary",
                "require": {
                    "php": "^8.4",
                    "oxid-nova/kernel-contracts": "^1.0"
                },
                "require-dev": {
                    "oxid-nova/quality": "^1.0"
                },
                "bin": ["bin/greet"]
            }
            JSON;
    }

    private static function phpunitConfiguration(): string
    {
        return <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <phpunit bootstrap="tests/bootstrap.php" cacheResult="false" failOnWarning="true">
                <testsuites>
                    <testsuite name="Unit">
                        <directory>tests/Unit</directory>
                    </testsuite>
                    <testsuite name="Integration">
                        <directory>tests/Integration</directory>
                    </testsuite>
                </testsuites>
            </phpunit>
            XML;
    }

    private static function entryPoint(): string
    {
        return <<<'PHP'
            #!/usr/bin/env php
            <?php

            declare(strict_types=1);

            require __DIR__ . '/../src/Greeter.php';

            echo (new OxidNova\Domain\Fixture\Greeter())->greet('nova'), "\n";

            PHP;
    }

    private static function greeter(): string
    {
        return <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace OxidNova\Domain\Fixture;

            final class Greeter
            {
                public function greet(string $name): string
                {
                    return 'Hello ' . $name;
                }
            }

            PHP;
    }

    private static function bootstrap(): string
    {
        return <<<'PHP'
            <?php

            declare(strict_types=1);

            require __DIR__ . '/../src/Greeter.php';

            PHP;
    }

    private static function greeterTest(): string
    {
        return <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace OxidNova\Domain\Fixture\Tests\Unit;

            use OxidNova\Domain\Fixture\Greeter;
            use PHPUnit\Framework\TestCase;

            final class GreeterTest extends TestCase
            {
                public function testGreets(): void
                {
                    self::assertSame('Hello nova', (new Greeter())->greet('nova'));
                }
            }

            PHP;
    }
}
