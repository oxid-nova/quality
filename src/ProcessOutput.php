<?php

declare(strict_types=1);

namespace OxidNova\Quality;

final readonly class ProcessOutput
{
    public function __construct(public int $exitCode, public string $text)
    {
    }
}
