<?php

declare(strict_types=1);

namespace OxidNova\Quality\Gate;

final readonly class Result
{
    public function __construct(public bool $passed, public string $output)
    {
    }
}
