<?php

declare(strict_types=1);

namespace Yajra\SQLLoader;

use Illuminate\Process\ProcessResult;

/**
 * Process result that reports the command with the password hidden, including in exceptions from throw().
 */
class SQLLoaderProcessResult extends ProcessResult
{
    public function __construct(ProcessResult $result, private readonly string $command)
    {
        parent::__construct($result->process);
    }

    public function command(): string
    {
        return $this->command;
    }
}
