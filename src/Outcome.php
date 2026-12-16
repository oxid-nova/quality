<?php

declare(strict_types=1);

namespace OxidNova\Quality;

/**
 * What the gate script prints and the exit code that it returns.
 */
final readonly class Outcome
{
    public function __construct(public int $exitCode, public string $text)
    {
    }
}
