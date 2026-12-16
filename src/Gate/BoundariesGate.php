<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

use OxidNova\Quality\Boundaries\DependencyRules;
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
        $violations = $this->rules->violations($project->manifest());

        return new Result($violations === [], implode("\n", $violations) . ($violations === [] ? '' : "\n"));
    }
}
