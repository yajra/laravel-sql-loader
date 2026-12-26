<?php

use Yajra\SQLLoader\Mode;
use Yajra\SQLLoader\SQLLoader;

use function Pest\Laravel\assertDatabaseCount;

test('it can load data to oracle table', function () {
    $count = DB::table('users')->count();

    SQLLoader::make()
        ->inFile(__DIR__.'/../data/users.dat')
        ->withHeaders()
        ->into('users')
        ->execute();

    assertDatabaseCount('users', $count + 4);
})->skip(! file_exists('/usr/local/bin/sqlldr'), 'This test is skipped because it requires SQLLDR binary.');

test('insert mode loads into an empty table and fails when it has rows', function () {
    // Seeded rows are in an uncommitted transaction, so the table is empty for sqlldr until the first load.
    $count = DB::table('users')->count();

    $load = function () {
        $loader = SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->withHeaders()
            ->mode(Mode::INSERT)
            ->into('users');
        $loader->execute();

        return $loader;
    };

    expect($load()->successful())->toBeTrue();
    assertDatabaseCount('users', $count + 4);

    $loader = $load();

    expect($loader->successful())->toBeFalse()
        ->and($loader->logs().$loader->output().$loader->errorOutput())->toContain('SQL*Loader-601');
    assertDatabaseCount('users', $count + 4);
})->skip(! file_exists('/usr/local/bin/sqlldr'), 'This test is skipped because it requires SQLLDR binary.');
