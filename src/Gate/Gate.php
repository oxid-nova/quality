<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

use OxidNova\Quality\Project;

interface Gate
{
    public function name(): string;

    public function check(Project $project): Result;
}
