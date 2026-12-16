<?php

declare(strict_types=1);

namespace OxidNova\Quality;

use InvalidArgumentException;

/**
 * The command line of the gate script: "--full" for all gates, or one or more "--gate=<name>".
 */
final readonly class Arguments
{
    public const string USAGE = "Usage: pre-commit-check --full | --gate=<name> [--gate=<name> ...]\n";

    /**
     * @param list<string> $gates empty when all gates are selected
     */
    private function __construct(public array $gates)
    {
    }

    /**
     * @param list<string> $arguments
     */
    public static function parse(array $arguments): self
    {
        $gates = [];
        foreach ($arguments as $argument) {
            if (!str_starts_with($argument, '--gate=') && $argument !== '--full') {
                throw new InvalidArgumentException('Unknown argument "' . $argument . '".');
            }
            if ($argument !== '--full') {
                $gates[] = substr($argument, strlen('--gate='));
            }
        }
        $full = in_array('--full', $arguments, true);
        if ($full === ($gates !== [])) {
            throw new InvalidArgumentException('Give "--full" or one or more "--gate=<name>".');
        }

        return new self($gates);
    }
}
