<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

use OxidNova\Quality\Boundaries\DependencyRules;
use OxidNova\Quality\Boundaries\TableOwnership;
use OxidNova\Quality\Project;

final readonly class BoundariesGate implements Gate
{
    public function __construct(private DependencyRules $rules)
    {
    }

    public function name(): string
    {
        return 'boundaries';
    }

    public function check(Project $project): Result
    {
        $violations = [...$this->rules->violations($project->manifest()), ...$this->foreignTables($project)];

        return new Result($violations === [], implode("\n", $violations) . ($violations === [] ? '' : "\n"));
    }

    /**
     * @return list<string> one message for each table in "src" that a domain module does not own
     */
    private function foreignTables(Project $project): array
    {
        $name = $project->manifest()['name'] ?? '';
        $ownership = TableOwnership::forPackage(is_string($name) ? basename($name) : '');
        if ($ownership === null) {
            return [];
        }
        $violations = [];
        foreach ($project->analysedFiles() as $file) {
            $path = substr($file, strlen($project->root) + 1);
            $found = str_starts_with($path, 'src/') ? $ownership->violations((string) file_get_contents($file)) : [];
            foreach ($found as $violation) {
                $violations[] = $path . ', ' . $violation;
            }
        }

        return $violations;
    }
}
