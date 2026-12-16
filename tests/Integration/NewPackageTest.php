<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Integration;

use OxidNova\Quality\ProcessOutput;
use OxidNova\Quality\ProcessRunner;
use PHPUnit\Framework\TestCase;

final class NewPackageTest extends TestCase
{
    public function testPackageFromTheTemplateIsCommitable(): void
    {
        $directory = sys_get_temp_dir() . '/oxid-nova-new-package-' . bin2hex(random_bytes(6));

        $created = $this->php('bin/new-package', ['kernel-contracts', $directory, 'PHP interfaces of the kernel.']);
        self::assertSame(0, $created->exitCode, $created->text);
        self::assertFileExists($directory . '/bin/pre-commit-check.sh');
        self::assertTrue(is_executable($directory . '/bin/pre-commit-check.sh'));
        $manifest = $this->read($directory, 'composer.json');
        self::assertStringContainsString('"name": "oxid-nova/kernel-contracts"', $manifest);
        self::assertStringContainsString('"OxidNova\\\\KernelContracts\\\\": "src/"', $manifest);
        self::assertStringNotContainsString('{{', $this->read($directory, 'tests/Unit/ManifestTest.php'));

        // The new package has no installed dependencies yet; it gets the tools of this package.
        symlink(dirname(__DIR__, 2) . '/vendor', $directory . '/vendor');
        (new ProcessRunner())->run(['git', 'init', '--quiet'], $directory);
        $gate = $this->php('bin/pre-commit-check', ['--full'], $directory);
        self::assertSame(0, $gate->exitCode, $gate->text);
        self::assertStringContainsString('Status: COMMITABLE', $gate->text);
    }

    public function testExistingDirectoryIsNotOverwritten(): void
    {
        $refused = $this->php('bin/new-package', ['kernel', sys_get_temp_dir(), 'The kernel.']);

        self::assertSame(2, $refused->exitCode, $refused->text);
        self::assertStringContainsString('already exists', $refused->text);
    }

    /**
     * @param list<string> $arguments
     */
    private function php(string $script, array $arguments, ?string $directory = null): ProcessOutput
    {
        $root = dirname(__DIR__, 2);

        return (new ProcessRunner())->run([PHP_BINARY, $root . '/' . $script, ...$arguments], $directory ?? $root);
    }

    private function read(string $directory, string $file): string
    {
        return (string) file_get_contents($directory . '/' . $file);
    }
}
