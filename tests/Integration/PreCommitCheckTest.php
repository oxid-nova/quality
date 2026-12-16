<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Integration;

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
    }

    /**
     * @return array{int, string}
     */
    private function runGate(FixtureProject $project, string ...$arguments): array
    {
        $command = [PHP_BINARY, dirname(__DIR__, 2) . '/bin/pre-commit-check', ...$arguments];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $project->root);
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);

        return [proc_close($process), $output];
    }
}
