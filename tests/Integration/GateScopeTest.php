<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Integration;

use OxidNova\Quality\ProcessRunner;
use OxidNova\Quality\Tests\Support\FixtureProject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The gate reads all PHP code of a package that ships or runs: "src", "tests", "config", "public" and the
 * entry points that composer.json names under "bin" (requirements review after sprint 05, finding F-8).
 * A test suite that the package does not define is a failure, not an empty run.
 */
final class GateScopeTest extends TestCase
{
    /** Runs correctly, but the type of the decoded value is not known. */
    private const string UNTYPED = "\$value = json_decode((string) file_get_contents(__FILE__), true);\n\n"
        . "return ['limit' => \$value + 1];\n";

    #[DataProvider('filesOutsideSrc')]
    public function testFindingOutsideSrcFailsItsGate(string $gate, string $file, string $content): void
    {
        $project = FixtureProject::clean();
        $project->write($file, $content);

        [$exitCode, $output] = $this->runGate($project, '--gate=' . $gate);

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('[FAIL] ' . $gate, $output);
        self::assertStringContainsString(basename($file), $output);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function filesOutsideSrc(): iterable
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\n";
        $script = "#!/usr/bin/env php\n" . $header;
        $marker = '@phpstan-' . 'ignore';
        yield 'type error in config' => ['phpstan', 'config/services.php', $header . self::UNTYPED];
        yield 'type error in public' => ['phpstan', 'public/index.php', $header . self::UNTYPED];
        yield 'type error in an entry point' => ['phpstan', 'bin/greet', $script . self::UNTYPED];
        yield 'style in config' => ['phpcs', 'config/routes.php', $header . "return ['a'=>1];\n"];
        yield 'style in public' => ['phpcs', 'public/index.php', $header . "echo 'a'.'b';\n"];
        yield 'style in an entry point' => ['phpcs', 'bin/greet', $script . "echo 'a'.'b';\n"];
        yield 'marker in config' => [
            'suppressions',
            'config/services.php',
            $header . "// {$marker} argument.type\nreturn [];\n",
        ];
        yield 'marker in an entry point' => ['suppressions', 'bin/greet', $script . "// {$marker}\necho 'a';\n"];
    }

    public function testCleanCodeOutsideSrcPasses(): void
    {
        $project = FixtureProject::clean();
        $project->write('config/services.php', "<?php\n\ndeclare(strict_types=1);\n\nreturn ['limit' => 1];\n");
        $project->write('public/index.php', "<?php\n\ndeclare(strict_types=1);\n\necho 'ready', \"\\n\";\n");

        [$exitCode, $output] = $this->runGate($project, '--full');

        self::assertSame(0, $exitCode, $output);
    }

    #[DataProvider('suites')]
    public function testSuiteThatThePackageDoesNotDefineFailsItsGate(string $gate, string $suite): void
    {
        $project = FixtureProject::clean();
        $configuration = (string) file_get_contents($project->root . '/phpunit.xml.dist');
        $project->write('phpunit.xml.dist', str_replace('"' . $suite . '"', '"' . $suite . 's"', $configuration));

        [$exitCode, $output] = $this->runGate($project, '--gate=' . $gate);

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('test suite "' . $suite . '"', $output);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function suites(): iterable
    {
        yield 'unit' => ['unit', 'Unit'];
        yield 'integration' => ['integration', 'Integration'];
    }

    /**
     * A package without an integration test defines the suite, and the suite is empty.
     */
    public function testSuiteWithoutATestPasses(): void
    {
        [$exitCode, $output] = $this->runGate(FixtureProject::clean(), '--gate=integration');

        self::assertSame(0, $exitCode, $output);
    }

    /**
     * @return array{int, string}
     */
    private function runGate(FixtureProject $project, string ...$arguments): array
    {
        $gate = dirname(__DIR__, 2) . '/bin/pre-commit-check';
        $output = (new ProcessRunner())->run([PHP_BINARY, $gate, ...array_values($arguments)], $project->root);

        return [$output->exitCode, $output->text];
    }
}
