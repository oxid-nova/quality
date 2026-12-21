<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Integration;

use OxidNova\Quality\ProcessRunner;
use OxidNova\Quality\Tests\Support\ContainerService;
use OxidNova\Quality\Tests\Support\FixtureProject;
use OxidNova\Quality\Tests\Support\Violation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PreCommitCheckTest extends TestCase
{
    public function testCleanPackageIsCommitable(): void
    {
        [$exitCode, $output] = $this->runGate(FixtureProject::clean(), '--full');

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('Status: COMMITABLE', $output);
        self::assertStringNotContainsString('[FAIL]', $output);
    }

    #[DataProvider('violations')]
    public function testViolationFailsItsGateOnly(string $gate, Violation $violation): void
    {
        $project = FixtureProject::clean();
        $violation->seed($project);

        [$exitCode, $output] = $this->runGate($project, '--full');

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('Status: NOT COMMITABLE (failed: ' . $gate . ')', $output);
    }

    /**
     * @return iterable<string, array{string, Violation}>
     */
    public static function violations(): iterable
    {
        foreach (Violation::cases() as $violation) {
            yield $violation->value => [$violation->value, $violation];
        }
    }

    /**
     * A domain module owns the tables with its name as prefix and reads no other table (A.6 rule 2).
     */
    public function testDomainModuleThatNamesATableOfADifferentModuleFailsTheBoundaries(): void
    {
        $project = FixtureProject::clean();
        $project->write('src/Products.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace OxidNova\Domain\Fixture;

            final class Products
            {
                public const string OWN = 'SELECT name FROM fixture_greetings';
                public const string FOREIGN = 'SELECT sku FROM catalog_products';
            }

            PHP);

        [$exitCode, $output] = $this->runGate($project, '--gate=boundaries');

        self::assertSame(1, $exitCode, $output);
        $message = 'src/Products.php, line 10: the table "catalog_products" does not start with "fixture_".';
        self::assertStringContainsString($message, $output);
        self::assertStringNotContainsString('fixture_greetings', $output);
    }

    public function testSingleGateRunsOnlyThatGate(): void
    {
        $project = FixtureProject::clean();
        Violation::Phpmd->seed($project);

        [$exitCode, $output] = $this->runGate($project, '--gate=phpcs');

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('[PASS] phpcs', $output);
        self::assertStringNotContainsString('phpmd', $output);
    }

    public function testUnknownGateIsAnError(): void
    {
        [$exitCode, $output] = $this->runGate(FixtureProject::clean(), '--gate=no-such-gate');

        self::assertSame(2, $exitCode, $output);
        self::assertStringContainsString('Unknown gate "no-such-gate"', $output);
    }

    public function testNoModeIsAnError(): void
    {
        [$exitCode, $output] = $this->runGate(FixtureProject::clean());

        self::assertSame(2, $exitCode, $output);
        self::assertStringContainsString('Usage:', $output);
        self::assertStringContainsString(
            'Gates: phpcs, phpstan, phpmd, suppressions, dead-code, boundaries, gitleaks, unit, integration',
            $output,
        );
    }

    public function testConstructorThatOnlyTheServiceContainerCallsIsDeadWithoutAContainerDump(): void
    {
        $project = FixtureProject::clean();
        $project->write('src/Mailer.php', ContainerService::mailer());

        [$exitCode, $output] = $this->runGate($project, '--gate=dead-code');

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('Mailer::__construct', $output);
    }

    public function testContainerDumpOfThePackageTellsTheGateWhatTheServiceContainerCalls(): void
    {
        $project = FixtureProject::clean();
        $project->write('src/Mailer.php', ContainerService::mailer());
        $project->write('tests/container-dump.php', ContainerService::dumpScript());
        $project->write('composer.json', ContainerService::manifest('tests/container-dump.php'));

        [$exitCode, $output] = $this->runGate($project, '--full');

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('Status: COMMITABLE', $output);
    }

    public function testContainerDumpThatFailsFailsTheGate(): void
    {
        $project = FixtureProject::clean();
        $project->write('tests/container-dump.php', "<?php\n\nexit(3);\n");
        $project->write('composer.json', ContainerService::manifest('tests/container-dump.php'));

        [$exitCode, $output] = $this->runGate($project, '--gate=dead-code');

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('[FAIL] dead-code', $output);
    }

    public function testMigrationMethodNameOfDoctrineIsAccepted(): void
    {
        $project = FixtureProject::clean();
        $project->write('src/Greeter.php', self::greeterWithMethod('up'));

        [$exitCode, $output] = $this->runGate($project, '--gate=phpmd');

        self::assertSame(0, $exitCode, $output);
    }

    public function testOtherShortMethodNameIsRefused(): void
    {
        $project = FixtureProject::clean();
        $project->write('src/Greeter.php', self::greeterWithMethod('go'));

        [$exitCode, $output] = $this->runGate($project, '--gate=phpmd');

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('ShortMethodName', $output);
    }

    private static function greeterWithMethod(string $name): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace OxidNova\Domain\Fixture;

            final class Greeter
            {
                public function greet(string \$name): string
                {
                    return 'Hello ' . \$name;
                }

                public function {$name}(): string
                {
                    return \$this->greet('nova');
                }
            }

            PHP;
    }

    /**
     * @return array{int, string}
     */
    private function runGate(FixtureProject $project, string ...$arguments): array
    {
        $command = [PHP_BINARY, dirname(__DIR__, 2) . '/bin/pre-commit-check', ...array_values($arguments)];
        $process = (new ProcessRunner())->run($command, $project->root);

        return [$process->exitCode, $process->text];
    }
}
