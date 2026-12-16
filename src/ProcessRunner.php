<?php

declare(strict_types=1);

namespace OxidNova\Quality;

use Symfony\Component\Process\Process;

final readonly class ProcessRunner
{
    /**
     * @param list<string> $command
     */
    public function run(array $command, string $workingDirectory): ProcessOutput
    {
        $process = new Process($command, $workingDirectory, timeout: null);
        $exitCode = $process->run();

        return new ProcessOutput($exitCode, $process->getOutput() . $process->getErrorOutput());
    }
}
