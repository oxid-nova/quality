<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Support;

/**
 * Fixture files for a package whose classes are created by a service container: no PHP code calls the
 * constructor, so only the container dump of the package shows that it is used.
 */
final class ContainerService
{
    public static function mailer(): string
    {
        return <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace OxidNova\Domain\Fixture;

            final class Mailer
            {
                public function __construct()
                {
                    date_default_timezone_set('UTC');
                }
            }

            PHP;
    }

    /**
     * The script of the package that writes the container dump to the file that the gate names.
     */
    public static function dumpScript(): string
    {
        return <<<'PHP'
            <?php

            declare(strict_types=1);

            $services = '<service id="mailer" class="OxidNova\Domain\Fixture\Mailer"/>';
            $container = '<container xmlns="http://symfony.com/schema/dic/services"><services>%s</services>';

            $arguments = $_SERVER['argv'] ?? null;
            $target = is_array($arguments) ? ($arguments[1] ?? null) : null;
            if (!is_string($target)) {
                exit(2);
            }

            file_put_contents($target, sprintf($container, $services) . '</container>');

            PHP;
    }

    public static function manifest(string $dumpScript): string
    {
        return <<<JSON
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
                "bin": ["bin/greet"],
                "extra": {
                    "oxid-nova": {
                        "container-dump": "{$dumpScript}"
                    }
                }
            }
            JSON;
    }
}
