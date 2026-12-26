<?php

declare(strict_types=1);

namespace Yajra\SQLLoader;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Symfony\Component\Process\Exception\RuntimeException;

class SQLLoaderTimedOutException extends ProcessTimedOutException
{
    /**
     * The original exception is not chained because its message includes the password.
     */
    public function __construct(string $command, private readonly int $timeout, ProcessResult $result)
    {
        $this->result = $result;

        RuntimeException::__construct("The process \"{$command}\" exceeded the timeout of {$timeout} seconds.");
    }

    /**
     * Get the number of seconds the process was allowed to run before timing out.
     *
     * Laravel 13 reads this from the original exception, which is not kept here.
     */
    public function exceededTimeout(): float
    {
        return (float) $this->timeout;
    }
}
