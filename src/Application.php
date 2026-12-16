<?php

declare(strict_types=1);

namespace OxidNova\Quality;

use InvalidArgumentException;
use OxidNova\Quality\Gate\Gate;
use OxidNova\Quality\Gate\GateCatalog;
use OxidNova\Quality\Gate\Result;
use RuntimeException;

final readonly class Application
{
    /**
     * @param list<Gate> $gates
     */
    private function __construct(private array $gates, private string $binDirectory)
    {
    }

    public static function create(string $binDirectory): self
    {
        $catalog = new GateCatalog(dirname(__DIR__) . '/config', new ProcessRunner());

        return new self($catalog->gates(), $binDirectory);
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, string $projectDirectory): Outcome
    {
        try {
            $selected = $this->select(Arguments::parse($arguments));
        } catch (InvalidArgumentException $exception) {
            return new Outcome(2, $exception->getMessage() . "\n" . Arguments::USAGE . $this->gateList());
        }
        $project = new Project($projectDirectory, $this->binDirectory);
        $text = '';
        $failed = [];
        foreach ($selected as $gate) {
            $result = $this->check($gate, $project);
            $text .= sprintf("[%s] %s\n", $result->passed ? 'PASS' : 'FAIL', $gate->name());
            if (!$result->passed) {
                $failed[] = $gate->name();
                $text .= $result->output;
            }
        }
        if ($failed !== []) {
            return new Outcome(1, $text . 'Status: NOT COMMITABLE (failed: ' . implode(', ', $failed) . ")\n");
        }

        return new Outcome(0, $text . "Status: COMMITABLE\n");
    }

    private function gateList(): string
    {
        $names = array_map(static fn (Gate $gate): string => $gate->name(), $this->gates);

        return 'Gates: ' . implode(', ', $names) . "\n";
    }

    /**
     * A gate that cannot run has not passed: a broken package never reads as clean.
     */
    private function check(Gate $gate, Project $project): Result
    {
        try {
            return $gate->check($project);
        } catch (RuntimeException $exception) {
            return new Result(false, $exception->getMessage() . "\n");
        }
    }

    /**
     * @return list<Gate>
     */
    private function select(Arguments $arguments): array
    {
        if ($arguments->gates === []) {
            return $this->gates;
        }
        $byName = [];
        foreach ($this->gates as $gate) {
            $byName[$gate->name()] = $gate;
        }
        $selected = [];
        foreach ($arguments->gates as $name) {
            $selected[] = $byName[$name] ?? throw new InvalidArgumentException('Unknown gate "' . $name . '".');
        }

        return $selected;
    }
}
