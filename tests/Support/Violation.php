<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Support;

/**
 * One deliberate violation for each gate. The value is the name of the gate that must fail.
 */
enum Violation: string
{
    case Phpcs = 'phpcs';
    case Phpstan = 'phpstan';
    case Phpmd = 'phpmd';
    case Suppressions = 'suppressions';
    case DeadCode = 'dead-code';
    case Boundaries = 'boundaries';
    case Gitleaks = 'gitleaks';
    case Unit = 'unit';

    public function seed(FixtureProject $project): void
    {
        match ($this) {
            self::Phpcs => $project->write('src/Greeter.php', $this->greeter("return 'Hello '.\$name;")),
            self::Phpstan => $project->write('src/Greeter.php', $this->greeter($this->untypedValue())),
            self::Phpmd => $project->write('src/Greeter.php', $this->greeter($this->elseLadder())),
            self::Suppressions => $project->write('src/Greeter.php', $this->suppressedElseLadder()),
            self::DeadCode => $project->write('bin/greet', "#!/usr/bin/env php\n<?php\n\ndeclare(strict_types=1);\n"),
            self::Boundaries => $project->write('composer.json', $this->manifestThatRequiresAnotherDomain()),
            self::Gitleaks => $this->commitAndRemoveSecret($project),
            self::Unit => $project->write('tests/Unit/GreeterTest.php', $this->failingTest()),
        };
    }

    private function greeter(string $body): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace OxidNova\Domain\Fixture;

            final class Greeter
            {
                public function greet(string \$name): string
                {
                    {$body}
                }
            }

            PHP;
    }

    /**
     * Runs correctly, but the type of the decoded value is not known.
     */
    private function untypedValue(): string
    {
        return "\$suffix = json_decode((string) file_get_contents(__FILE__), true);\n"
            . "        return 'Hello ' . \$name . \$suffix;";
    }

    private function elseLadder(): string
    {
        return <<<'PHP'
            if ($name === '') {
                        return 'Hello';
                    } else {
                        return 'Hello ' . $name;
                    }
            PHP;
    }

    /**
     * The marker hides the finding from PHPMD, so only the suppression gate can fail.
     */
    private function suppressedElseLadder(): string
    {
        $marker = '@Suppress' . 'Warnings("PHPMD.ElseExpression")';
        $signature = 'public function greet(string $name): string';

        return str_replace($signature, "/** {$marker} */\n    {$signature}", $this->greeter($this->elseLadder()));
    }

    private function manifestThatRequiresAnotherDomain(): string
    {
        return <<<'JSON'
            {
                "name": "oxid-nova/domain-fixture",
                "type": "library",
                "license": "proprietary",
                "require": {
                    "php": "^8.4",
                    "oxid-nova/kernel-contracts": "^1.0",
                    "oxid-nova/domain-catalog": "^1.0"
                },
                "bin": ["bin/greet"]
            }
            JSON;
    }

    /**
     * The secret is in the history only: removal from the tree is not sufficient.
     */
    private function commitAndRemoveSecret(FixtureProject $project): void
    {
        $token = 'ghp_' . substr(strtr(base64_encode(random_bytes(48)), '+/=', 'abc'), 0, 36);
        $project->write('deploy.env', "GITHUB_TOKEN={$token}\n");
        $project->commit('Add deployment settings');
        $project->delete('deploy.env');
        $project->commit('Remove deployment settings');
    }

    private function failingTest(): string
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
                    self::assertSame('Goodbye nova', (new Greeter())->greet('nova'));
                }
            }

            PHP;
    }
}
