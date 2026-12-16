<?php

declare(strict_types=1);

namespace OxidNova\Quality\Tests\Support;

use OxidNova\Quality\ProcessRunner;
use RuntimeException;

/**
 * A throwaway package in the temporary directory. Fixtures are written at run time and are never committed,
 * so that a deliberate violation or a seeded secret is never part of this repository.
 */
final class FixtureProject
{
    private function __construct(public readonly string $root)
    {
    }

    public static function clean(): self
    {
        $project = new self(sys_get_temp_dir() . '/oxid-nova-fixture-' . bin2hex(random_bytes(6)));
        foreach (CleanPackage::files() as $path => $content) {
            $project->write($path, $content);
        }
        $project->git('init', '--quiet', '--initial-branch=main');
        $project->commit('Clean package');

        return $project;
    }

    public function write(string $path, string $content): void
    {
        $file = $this->root . '/' . $path;
        if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0777, true)) {
            throw new RuntimeException('Cannot create ' . dirname($file));
        }
        file_put_contents($file, $content);
    }

    public function delete(string $path): void
    {
        unlink($this->root . '/' . $path);
    }

    public function commit(string $message): void
    {
        $this->git('add', '--all');
        $this->git('commit', '--quiet', '--message', $message);
    }

    private function git(string ...$arguments): void
    {
        $identity = ['-c', 'user.name=fixture', '-c', 'user.email=fixture@example.test'];
        $process = (new ProcessRunner())->run(['git', ...$identity, ...array_values($arguments)], $this->root);
        if ($process->exitCode !== 0) {
            throw new RuntimeException('git ' . implode(' ', $arguments) . ' failed: ' . $process->text);
        }
    }
}
