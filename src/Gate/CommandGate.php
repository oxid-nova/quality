<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

use Closure;
use OxidNova\Quality\ProcessRunner;
use OxidNova\Quality\Project;

/**
 * A gate that passes when each of its commands exits with code 0.
 */
final readonly class CommandGate implements Gate
{
    /**
     * @param Closure(Project): list<list<string>> $commands
     */
    public function __construct(private string $name, private Closure $commands, private ProcessRunner $runner)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function check(Project $project): Result
    {
        $output = '';
        foreach (($this->commands)($project) as $command) {
            $process = $this->runner->run($command, $project->root);
            $output .= $process->text;
            if ($process->exitCode !== 0) {
                return new Result(false, $output);
            }
        }

        return new Result(true, $output);
    }
}
