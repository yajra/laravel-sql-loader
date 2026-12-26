<?php

declare(strict_types=1);

namespace Yajra\SQLLoader;

class TnsBuilder
{
    public static function make(?string $connection = null, bool $hidePassword = false): string
    {
        $connection ??= config('sql-loader.connection', 'oracle');
        $username = config('database.connections.'.$connection.'.username');
        $password = config('database.connections.'.$connection.'.password');
        $host = config('database.connections.'.$connection.'.host');
        $port = config('database.connections.'.$connection.'.port');
        $database = config('database.connections.'.$connection.'.database');

        $password = $hidePassword ? '********' : self::quotePassword((string) $password);

        return $username.'/'.$password.'@'.$host.':'.$port.'/'.$database;
    }

    /**
     * Quote passwords that are not plain Oracle identifiers, so they are not parsed as part of the connect string.
     */
    private static function quotePassword(string $password): string
    {
        if (preg_match('/^([a-zA-Z][\w$#]*)?$/D', $password) === 1 || preg_match('/^".*"$/Ds', $password) === 1) {
            return $password;
        }

        // sqlldr treats backslashes as escape characters only before a quote, including the closing one.
        return '"'.preg_replace('/\\\\+(?=[\'"]|\z)/', '$0$0', $password).'"';
    }
}
