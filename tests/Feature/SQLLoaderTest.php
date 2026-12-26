<?php

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process as SymfonyProcess;
use Yajra\SQLLoader\SQLLoader;
use Yajra\SQLLoader\SQLLoaderTimedOutException;
use Yajra\SQLLoader\TnsBuilder;

describe('SQL Loader', function () {
    test('it throws an error on invalid/non-existent file', function () {
        $loader = new SQLLoader(['skip=1', 'load=2']);
        $loader->inFile('file.dat');
    })->throws(InvalidArgumentException::class, 'File [file.dat] does not exist.');

    test('it can create an instance and build the command', function () {
        expect(SQLLoader::make())->toBeInstanceOf(SQLLoader::class);

        $file = __DIR__.'/../data/users.dat';

        $loader = new SQLLoader(['skip=1', 'load=2']);
        $loader->inFile(path: $file, badFile: 'users.bad', discardFile: 'users.dis', discardMax: '1')
            ->as('users.ctl')
            ->into('users', ['id', 'name', 'email']);

        expect($loader)->toBeInstanceOf(SQLLoader::class);

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain('OPTIONS(skip=1, load=2)')
            ->toContain("INFILE '{$file}'")
            ->toContain("BADFILE 'users.bad'")
            ->toContain("DISCARDFILE 'users.dis'")
            ->toContain('DISCARDMAX 1')
            ->toContain('APPEND')
            ->toContain('INTO TABLE "USERS"')
            ->toContain("FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"'")
            ->toContain('(')
            ->toContain('  id,')
            ->toContain('  name,')
            ->toContain('  email')
            ->toContain(')');
    });

    test('sqlldr process is invoked', function () {
        Process::fake();

        $file = __DIR__.'/../data/users.dat';

        $loader = new SQLLoader(['skip=1']);
        $loader->inFile($file)
            ->as('users.ctl')
            ->into('users', ['id', 'name', 'email'])
            ->execute();

        Process::assertRan(function (PendingProcess $process, ProcessResult $result) {
            $username = config('database.connections.oracle.username');
            $password = config('database.connections.oracle.password');
            $host = config('database.connections.oracle.host');
            $port = config('database.connections.oracle.port');
            $database = config('database.connections.oracle.database');

            $controlFile = Storage::disk('local')->path('users.ctl');

            return str_contains(implode(' ', $process->command), "sqlldr userid={$username}/{$password}@{$host}:{$port}/{$database} control={$controlFile}");
        });
    });

    test('it allows * input file', function () {
        Process::fake();

        $loader = new SQLLoader(['skip=1']);
        $loader->inFile('*')
            ->as('users.ctl')
            ->into('users', ['id', 'name', 'email'])
            ->execute();

        Process::assertRan(function (PendingProcess $process, ProcessResult $result) {
            $tns = TnsBuilder::make();
            $controlFile = Storage::disk('local')->path('users.ctl');

            return str_contains(implode(' ', $process->command), "sqlldr userid={$tns} control={$controlFile}");
        });
    });

    test('it accepts multiple input files', function () {
        Process::fake();

        $loader = new SQLLoader(['skip=1']);
        $loader->inFile(__DIR__.'/../data/users.dat')
            ->inFile(__DIR__.'/../data/roles.dat')
            ->as('users.ctl')
            ->into('users', ['id', 'name', 'email'])
            ->execute();

        Process::assertRan(function (PendingProcess $process, ProcessResult $result) {
            $tns = TnsBuilder::make();
            $controlFile = Storage::disk('local')->path('users.ctl');

            return str_contains(implode(' ', $process->command), "sqlldr userid={$tns} control={$controlFile}");
        });
    });

    test('it can use another database connection', function () {
        Process::fake();

        $loader = new SQLLoader(['skip=1']);
        $loader->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->connection('mysql')
            ->into('users', ['id', 'name', 'email'])
            ->execute();

        Process::assertRan(function (PendingProcess $process, ProcessResult $result) {
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host');
            $port = config('database.connections.mysql.port');
            $database = config('database.connections.mysql.database');
            $controlFile = Storage::disk('local')->path('users.ctl');

            return str_contains(implode(' ', $process->command), "sqlldr userid={$username}/{$password}@{$host}:{$port}/{$database} control={$controlFile}");
        });
    });

    test('it can detect FILLER and DATE columns', function () {
        Process::fake();

        $loader = new SQLLoader;
        $loader->inFile(__DIR__.'/../data/filler.dat')
            ->as('users.ctl')
            ->withHeaders()
            ->into('users')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain("INFILE '".__DIR__.'/../data/filler.dat')
            ->toContain('INTO TABLE "USERS"')
            ->toContain('FIELDS TERMINATED BY \',\' OPTIONALLY ENCLOSED BY \'"\'')
            ->toContain('TRAILING NULLCOLS')
            ->toContain('(')
            ->toContain('"NAME",')
            ->toContain('"EMAIL",')
            ->toContain('"PHONE" FILLER', $controlFile)
            ->toContain('"CREATED_AT" DATE')
            ->toContain(')');
    });

    test('it can detect BOOLEAN columns and set the default value if empty', function () {
        Process::fake();

        $loader = new SQLLoader;
        $loader->inFile(__DIR__.'/../data/filler.dat')
            ->as('users.ctl')
            ->withHeaders()
            ->into('users')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain('"NAME"')
            ->toContain('"EMAIL"')
            ->toContain('"PHONE" FILLER')
            ->toContain('"CREATED_AT" DATE')
            ->toContain('"IS_ACTIVE" "DECODE(:is_active, \'\', \'1\', :is_active)"');
    });

    test('it can detect BOOLEAN columns and set the default value to 0 if no default was defined', function () {
        Process::fake();

        $loader = new SQLLoader;
        $loader->inFile(__DIR__.'/../data/filler.dat')
            ->as('users.ctl')
            ->withHeaders()
            ->into('users_bool_no_default')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain('"NAME"')
            ->toContain('"EMAIL"')
            ->toContain('"PHONE" FILLER')
            ->toContain('"CREATED_AT" DATE')
            ->toContain('"IS_ACTIVE" "DECODE(:is_active, \'\', \'0\', :is_active)"');
    });

    test('it accepts withHeader on input file with wildcard', function () {
        Process::fake();

        $loader = new SQLLoader;
        $path = __DIR__.'/../data/wildcard/*.dat';
        $loader->inFile($path)
            ->as('users.ctl')
            ->withHeaders()
            ->into('users')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain("INFILE '{$path}'")
            ->toContain('INTO TABLE "USERS"')
            ->toContain('FIELDS TERMINATED BY \',\' OPTIONALLY ENCLOSED BY \'"\'')
            ->toContain('TRAILING NULLCOLS')
            ->toContain('(')
            ->toContain('"NAME",')
            ->toContain('"EMAIL"')
            ->toContain(')');
    });

    test('it can set the default date format', function () {
        Process::fake();

        $loader = new SQLLoader;
        $loader->inFile(__DIR__.'/../data/filler.dat')
            ->as('users.ctl')
            ->dateFormat('YYYY-MM-DD')
            ->withHeaders()
            ->into('users')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain("DATE FORMAT 'YYYY-MM-DD'\n")
            ->toContain("TIMESTAMP FORMAT 'YYYY-MM-DD'\n")
            ->toContain("TIMESTAMP WITH TIME ZONE 'YYYY-MM-DD'\n")
            ->toContain("TIMESTAMP WITH LOCAL TIME ZONE 'YYYY-MM-DD'\n");
    });

    test('it can process constants columns', function () {
        Process::fake();

        $loader = new SQLLoader;
        $loader->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->withHeaders()
            ->constants([
                'created_by CONSTANT 1',
                'created_at EXPRESSION "current_timestamp(3)"',
                'updated_by CONSTANT 1',
                'updated_at EXPRESSION "current_timestamp(3)"',
            ])
            ->into('users')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain("\"NAME\",\n")
            ->toContain("\"EMAIL\",\n")
            ->toContain("created_by CONSTANT 1,\n")
            ->toContain("created_at EXPRESSION \"current_timestamp(3)\",\n")
            ->toContain("updated_by CONSTANT 1,\n")
            ->toContain("updated_at EXPRESSION \"current_timestamp(3)\"\n");
    });

    test('it can set input file os file proc clause', function () {
        Process::fake();

        $loader = new SQLLoader;
        $loader->inFile(__DIR__.'/../data/users.dat', osFileProcClause: 'os file proc')
            ->as('users.ctl')
            ->withHeaders()
            ->into('users')
            ->execute();

        $controlFile = $loader->buildControlFile();

        expect($controlFile)->toBeString()
            ->toContain("INFILE '".__DIR__."/../data/users.dat' \"os file proc\"")
            ->toContain('INTO TABLE "USERS"')
            ->toContain('FIELDS TERMINATED BY \',\' OPTIONALLY ENCLOSED BY \'"\'')
            ->toContain('TRAILING NULLCOLS')
            ->toContain('(')
            ->toContain('"NAME",')
            ->toContain('"EMAIL"')
            ->toContain(')');
    });

    test('it always passes the log path', function () {
        Process::fake();

        $log = sys_get_temp_dir().'/custom.log';

        $loader = SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->logsTo($log)
            ->into('users', ['name', 'email']);

        $loader->execute();
        $loader->execute();

        Process::assertRanTimes(fn (PendingProcess $process) => in_array("log={$log}", $process->command, true), 2);
    });

    test('it passes the default log path on every run', function () {
        Process::fake();

        $loader = SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->into('users', ['name', 'email']);

        $loader->execute();
        $loader->execute();

        $log = Storage::disk('local')->path('users.log');

        Process::assertRanTimes(fn (PendingProcess $process) => in_array("log={$log}", $process->command, true), 2);
    });

    test('it quotes log paths with spaces', function () {
        Process::fake();

        SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->logsTo('/tmp/my logs/users.log')
            ->into('users', ['name', 'email'])
            ->execute();

        Process::assertRan(fn (PendingProcess $process) => in_array("log='/tmp/my logs/users.log'", $process->command, true));
    });

    test('it passes special character passwords as a single argument', function () {
        Process::fake();
        config(['database.connections.special' => config('database.connections.oracle')]);

        $loader = SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->connection('special')
            ->into('users', ['name', 'email']);

        // Changed after into(), which connects to the database.
        config(['database.connections.special.password' => "p@s/s w'd;\$HOME"]);
        $loader->execute();

        Process::assertRan(fn (PendingProcess $process) => $process->command[1] === 'userid=system/"p@s/s w\'d;$HOME"@localhost:1521/xe');

        expect($loader->debug())
            ->toContain('userid=system/********@localhost:1521/xe')
            ->not->toContain('p@s/s');
    });

    test('it hides the password when the process times out', function () {
        $binary = sys_get_temp_dir().'/sqlldr-'.uniqid();
        file_put_contents($binary, "#!/bin/sh\nexec sleep 5\n");
        chmod($binary, 0755);

        config([
            'sql-loader.sqlldr' => $binary,
            'database.connections.special' => config('database.connections.oracle'),
        ]);

        try {
            $loader = SQLLoader::make()
                ->inFile(__DIR__.'/../data/users.dat')
                ->as('users.ctl')
                ->connection('special')
                ->into('users', ['name', 'email']);

            // Changed after into(), which connects to the database.
            config(['database.connections.special.password' => 'secret@password']);
            $loader->execute(1);

            $this->fail('Expected a timeout.');
        } catch (ProcessTimedOutException $e) {
            expect($e->getMessage())
                ->toContain('userid=system/********@localhost:1521/xe')
                ->toContain('exceeded the timeout of 1 seconds')
                ->not->toContain('secret')
                ->and($e->getPrevious())->toBeNull()
                ->and($e)->toBeInstanceOf(SQLLoaderTimedOutException::class)
                ->and($e->exceededTimeout())->toBe(1.0)
                ->and($e->result->command())->not->toContain('secret');
        } finally {
            unlink($binary);
        }
    });

    test('it hides the password when the process fails to start', function () {
        Process::fake(fn (PendingProcess $process) => throw new ProcessStartFailedException(
            new SymfonyProcess($process->command), 'No such file or directory'
        ));

        config(['database.connections.special' => config('database.connections.oracle')]);

        $loader = SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->connection('special')
            ->into('users', ['name', 'email']);

        // Changed after into(), which connects to the database.
        config(['database.connections.special.password' => 'secret@password']);

        try {
            $loader->execute();

            $this->fail('Expected a start failure.');
        } catch (RuntimeException $e) {
            expect($e->getMessage())
                ->toContain('userid=system/********@localhost:1521/xe')
                ->toEndWith(']: No such file or directory')
                ->not->toContain('secret')
                ->and($e->getPrevious())->toBeNull();
        }
    });

    test('it hides the password in the process result', function () {
        config([
            'sql-loader.sqlldr' => PHP_OS_FAMILY === 'Darwin' ? '/usr/bin/false' : '/bin/false',
            'database.connections.special' => config('database.connections.oracle'),
        ]);

        $loader = SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->connection('special')
            ->into('users', ['name', 'email']);

        // Changed after into(), which connects to the database.
        config(['database.connections.special.password' => 'secret@password']);
        $result = $loader->execute();

        expect($result->exitCode())->toBe(1)
            ->and($result->command())->toContain('userid=system/********@')->not->toContain('secret')
            ->and(fn () => $result->throw())->toThrow(function (ProcessFailedException $e) {
                expect($e->getMessage())->toContain('********')->not->toContain('secret');
            });
    });

    test('it adds the log extension like sqlldr does', function (string $path, string $expected) {
        Process::fake();

        SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->logsTo($path)
            ->into('users', ['name', 'email'])
            ->execute();

        Process::assertRan(fn (PendingProcess $process) => in_array("log={$expected}", $process->command, true));
    })->with([
        'no extension' => ['/tmp/v1.2/users', '/tmp/v1.2/users.log'],
        'other extension' => ['/tmp/users.txt', '/tmp/users.txt'],
        'trailing dot' => ['/tmp/users.', '/tmp/users.'],
        'null device' => ['/dev/null', '/dev/null'],
    ]);

    test('it uses the default log path when the path is empty', function () {
        Process::fake();

        SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->logsTo('')
            ->into('users', ['name', 'email'])
            ->execute();

        $log = Storage::disk('local')->path('users.log');

        Process::assertRan(fn (PendingProcess $process) => in_array("log={$log}", $process->command, true));
    });

    test('it escapes backslashes in paths', function () {
        Process::fake();

        SQLLoader::make()
            ->inFile(__DIR__.'/../data/users.dat')
            ->as('users.ctl')
            ->logsTo('/tmp/a\b.log')
            ->into('users', ['name', 'email'])
            ->execute();

        Process::assertRan(fn (PendingProcess $process) => in_array('log=/tmp/a\\\\b.log', $process->command, true));
    })->skip(DIRECTORY_SEPARATOR !== '/', 'Backslash is the directory separator on Windows.');

    test('it deletes the data files only when the load is successful', function (int $exitCode, bool $deleted) {
        Process::fake(['*' => Process::result(exitCode: $exitCode)]);

        $directory = sys_get_temp_dir().'/sql-loader-'.uniqid();
        File::makeDirectory($directory);
        $files = ["{$directory}/users.csv", "{$directory}/users.bad", "{$directory}/users.dis"];
        $log = "{$directory}/users.log";

        foreach ([...$files, $log] as $file) {
            File::put($file, 'content');
        }

        try {
            $loader = SQLLoader::make()
                ->inFile(...$files)
                ->as('users.ctl')
                ->logsTo($log)
                ->deleteFilesAfterRun()
                ->into('users', ['name', 'email']);
            $loader->execute();

            foreach ($files as $file) {
                expect(File::exists($file))->toBe(! $deleted);
            }

            expect(File::exists($log))->toBeFalse()
                ->and($loader->logs())->toBe('content')
                ->and(Storage::disk('local')->exists('users.ctl'))->toBeFalse();
        } finally {
            File::deleteDirectory($directory);
        }
    })->with([
        'success' => [0, true],
        'failure' => [1, false],
        'rejected rows' => [2, false],
    ]);

    test('it does not read or delete the null device', function () {
        Process::fake();
        File::partialMock()->shouldNotReceive('delete')->with('/dev/null');

        $loader = SQLLoader::make()
            ->inFile('*')
            ->as('users.ctl')
            ->logsTo('/dev/null')
            ->deleteFilesAfterRun()
            ->into('users', ['name', 'email']);
        $loader->execute();

        expect($loader->logs())->toBe('No log file available');
    });

    test('it reads wildcard headers from the first matching file', function () {
        Process::fake();

        $directory = sys_get_temp_dir().'/sql-loader-[1]-'.uniqid();
        File::makeDirectory($directory.'/a', recursive: true);
        File::put($directory.'/a.txt', "wrong\n");
        File::put($directory.'/a/a.csv', "nested\n");
        File::put($directory.'/users-2.csv', "second\n");
        File::put($directory.'/users-1.csv', "name,email\n");

        try {
            $loader = SQLLoader::make()
                ->inFile($directory.'/*.csv')
                ->withHeaders()
                ->into('users');

            expect($loader->tables[0]->columns)->toBe(['"NAME"', '"EMAIL"']);
        } finally {
            File::deleteDirectory($directory);
        }
    });

    test('it throws an error when no file matches the wildcard', function () {
        SQLLoader::make()
            ->inFile(__DIR__.'/../data/wildcard/*.csv')
            ->withHeaders();
    })->throws(InvalidArgumentException::class, 'No files match [');
});
