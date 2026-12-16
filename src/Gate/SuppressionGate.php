<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

use OxidNova\Quality\Project;

/**
 * Static analysis is never suppressed: no marker that switches a tool off is permitted in the code.
 */
final readonly class SuppressionGate implements Gate
{
    /**
     * @param list<string> $markers
     */
    public function __construct(private array $markers)
    {
    }

    public function name(): string
    {
        return 'suppressions';
    }

    public function check(Project $project): Result
    {
        $findings = [];
        foreach ($project->directories('src', 'tests') as $directory) {
            foreach ($project->phpFiles($directory) as $file) {
                $findings = [...$findings, ...$this->findingsIn($file, $project->root)];
            }
        }

        return new Result($findings === [], implode('', $findings));
    }

    /**
     * @return list<string>
     */
    private function findingsIn(string $file, string $root): array
    {
        $findings = [];
        foreach (file($file) ?: [] as $index => $line) {
            foreach ($this->markers as $marker) {
                if (str_contains($line, $marker)) {
                    $findings[] = sprintf("%s:%d: %s\n", substr($file, strlen($root) + 1), $index + 1, $marker);
                }
            }
        }

        return $findings;
    }
}
