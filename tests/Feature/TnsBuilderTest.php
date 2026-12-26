<?php

use Yajra\SQLLoader\TnsBuilder;

use function PHPUnit\Framework\assertEquals;

describe('TNS Builder', function () {
    test('it can generate a tns string', function () {
        $username = config('database.connections.oracle.username');
        $password = config('database.connections.oracle.password');
        $host = config('database.connections.oracle.host');
        $port = config('database.connections.oracle.port');
        $database = config('database.connections.oracle.database');

        assertEquals("$username/$password@$host:$port/$database", TnsBuilder::make());
    });

    test('it accepts a connection', function () {
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');
        $database = config('database.connections.mysql.database');

        assertEquals("$username/$password@$host:$port/$database", TnsBuilder::make('mysql'));
    });

    test('it quotes passwords with special characters', function (string $password, string $expected) {
        config(['database.connections.oracle.password' => $password]);

        assertEquals("system/{$expected}@localhost:1521/xe", TnsBuilder::make());
    })->with([
        'plain' => ['Oracle_1$#', 'Oracle_1$#'],
        'special' => ["p@s/s w'd", "\"p@s/s w'd\""],
        'leading digit' => ['123secret', '"123secret"'],
        'empty' => ['', ''],
        'inner backslash' => ['a\b', '"a\b"'],
        'trailing backslashes' => ['a\b\\\\', '"a\b\\\\\\\\"'],
        'backslash before a quote' => ["a\\'b", "\"a\\\\'b\""],
        'already quoted' => ['"p@ss"', '"p@ss"'],
    ]);

    test('it can hide the password', function () {
        assertEquals('system/********@localhost:1521/xe', TnsBuilder::make(hidePassword: true));
    });
});
