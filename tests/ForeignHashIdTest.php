<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignIdColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

describe('foreignHashId', function () {
    beforeEach(function () {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->hashId()->primary();
        });
        // The SQLite test connection doesn't enforce foreign keys by default.
        Schema::enableForeignKeyConstraints();
    });

    it('returns a ForeignIdColumnDefinition', function () {
        Schema::create('posts', function (Blueprint $table) {
            expect($table->foreignHashId('user_id'))->toBeInstanceOf(ForeignIdColumnDefinition::class);
        });
    });

    it('defines a char column with the default length', function () {
        Schema::create('posts', function (Blueprint $table) {
            $column = $table->foreignHashId('user_id');

            expect($column->type)->toBe('char')
                ->and($column->length)->toBe(16);
        });
    });

    it('defines a char column with a custom length', function () {
        Schema::create('posts', function (Blueprint $table) {
            $column = $table->foreignHashId('user_id', 20);

            expect($column->type)->toBe('char')
                ->and($column->length)->toBe(20);
        });
    });

    it('creates a foreign key with constrained()', function () {
        Schema::create('posts', function (Blueprint $table) {
            $table->foreignHashId('user_id')->constrained();
        });

        $foreignKeys = Schema::getForeignKeys('posts');

        expect($foreignKeys)->toHaveCount(1)
            ->and($foreignKeys[0]['columns'])->toBe(['user_id'])
            ->and($foreignKeys[0]['foreign_table'])->toBe('users')
            ->and($foreignKeys[0]['foreign_columns'])->toBe(['id']);
    });

    it('creates a foreign key with references()->on()', function () {
        Schema::create('posts', function (Blueprint $table) {
            $table->foreignHashId('author_id')->references('id')->on('users');
        });

        $foreignKeys = Schema::getForeignKeys('posts');

        expect($foreignKeys)->toHaveCount(1)
            ->and($foreignKeys[0]['columns'])->toBe(['author_id'])
            ->and($foreignKeys[0]['foreign_table'])->toBe('users')
            ->and($foreignKeys[0]['foreign_columns'])->toBe(['id']);
    });

    it('enforces the foreign key', function () {
        Schema::create('posts', function (Blueprint $table) {
            $table->foreignHashId('user_id')->constrained();
        });

        DB::table('posts')->insert(['user_id' => 'AAAAAAAAAAAAAAAA']);
    })->throws(QueryException::class);

    it('cascades deletes with cascadeOnDelete()', function () {
        Schema::create('posts', function (Blueprint $table) {
            $table->foreignHashId('user_id')->constrained()->cascadeOnDelete();
        });

        DB::table('users')->insert(['id' => 'AAAAAAAAAAAAAAAA']);
        DB::table('posts')->insert(['user_id' => 'AAAAAAAAAAAAAAAA']);

        DB::table('users')->delete();

        expect(DB::table('posts')->count())->toBe(0);
    });

    it('lets PHPStan see foreign key methods chained on it', function () {
        $config = __DIR__.'/Fixtures/PHPStan/phpstan.fixture.neon';
        $phpstan = dirname(__DIR__).'/vendor/bin/phpstan';

        // The macros live outside the analysed paths, so a cached result could hide a regression.
        (new Process([$phpstan, 'clear-result-cache', '-c', $config, '-q'], dirname(__DIR__)))->mustRun();

        $process = new Process([$phpstan, 'analyse', '-c', $config, '--no-progress', '--error-format=raw'], dirname(__DIR__));
        $process->setTimeout(120)->run();

        expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());
    });

    it('is declared by the shipped PHPStan stub when Larastan cannot discover the macros', function () {
        $workingPath = __DIR__.'/Fixtures/PHPStan/without-macros';
        $config = $workingPath.'/phpstan.fixture.neon';
        $phpstan = dirname(__DIR__).'/vendor/bin/phpstan';

        (new Process([$phpstan, 'clear-result-cache', '-c', $config, '-q'], $workingPath))->mustRun();

        // Run from a directory whose bootstrap/app.php doesn't register the package provider.
        $process = new Process([$phpstan, 'analyse', '-c', $config, '--no-progress', '--error-format=raw'], $workingPath);
        $process->setTimeout(120)->run();

        expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());
    });
});
