<?php

use Illuminate\Container\Container;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Facade;
use Yajra\SQLLoader\SQLLoader;

afterEach(function () {
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication(null);
    Mockery::close();
});

test('it detects date columns by schema type', function (string $type, string $expected) {
    $builder = Mockery::mock(Builder::class);
    $builder->shouldReceive('getColumns')->with('users')->andReturn([
        ['name' => 'created_at', 'type' => $type, 'nullable' => true, 'default' => null, 'length' => 11],
    ]);

    $db = Mockery::mock();
    $db->shouldReceive('connection->getSchemaBuilder')->andReturn($builder);

    $app = new Container;
    $app->instance('db', $db);
    Facade::setFacadeApplication($app);

    $columns = (new SQLLoader)->connection('oracle')->createColumnsFromHeaders('users', ['created_at']);

    expect($columns)->toBe([$expected]);
})->with([
    'date' => ['date', '"CREATED_AT" DATE'],
    'datetime' => ['datetime', '"CREATED_AT" DATE'],
    'timestamp' => ['timestamp', '"CREATED_AT" DATE'],
    'timestamp(0)' => ['timestamp(0)', '"CREATED_AT" DATE'],
    'timestamp(3)' => ['timestamp(3)', '"CREATED_AT" DATE'],
    'timestamp(6)' => ['timestamp(6)', '"CREATED_AT" DATE'],
    'timestamp(9)' => ['timestamp(9)', '"CREATED_AT" DATE'],
    'varchar2' => ['varchar2', '"CREATED_AT"'],
]);
