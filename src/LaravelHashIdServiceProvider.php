<?php

namespace Bretterer\LaravelHashId;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Database\Schema\ForeignIdColumnDefinition;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class LaravelHashIdServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerBlueprintMacros();
        $this->registerValidationRules();
        $this->registerStrMacros();
    }

    protected function registerBlueprintMacros(): void
    {
        Blueprint::macro('hashId', function (string $column = 'id', int $length = LaravelHashId::DEFAULT_LENGTH, ?string $prefix = null): ColumnDefinition {
            /** @var Blueprint $this */
            return $this->char($column, LaravelHashId::columnLength($prefix, $length));
        });

        Blueprint::macro('foreignHashId', function (string $column, int $length = LaravelHashId::DEFAULT_LENGTH, ?string $prefix = null): ForeignIdColumnDefinition {
            /** @var Blueprint $this */
            $definition = new ForeignIdColumnDefinition($this, [
                'type' => 'char',
                'name' => $column,
                'length' => LaravelHashId::columnLength($prefix, $length),
            ]);

            $this->addColumnDefinition($definition);

            return $definition;
        });

        Blueprint::macro('hashIdMorphs', function (string $name, ?string $indexName = null, int $length = LaravelHashId::DEFAULT_LENGTH, ?string $prefix = null): void {
            /** @var Blueprint $this */
            $this->string("{$name}_type");
            $this->char("{$name}_id", LaravelHashId::columnLength($prefix, $length));
            $this->index(["{$name}_type", "{$name}_id"], $indexName);
        });

        Blueprint::macro('nullableHashIdMorphs', function (string $name, ?string $indexName = null, int $length = LaravelHashId::DEFAULT_LENGTH, ?string $prefix = null): void {
            /** @var Blueprint $this */
            $this->string("{$name}_type")->nullable();
            $this->char("{$name}_id", LaravelHashId::columnLength($prefix, $length))->nullable();
            $this->index(["{$name}_type", "{$name}_id"], $indexName);
        });
    }

    protected function registerStrMacros(): void
    {
        Str::macro('hashId', fn (int $length = LaravelHashId::DEFAULT_LENGTH): string => (new LaravelHashId)->generate($length));

        Str::macro('isHashId', fn (string $value, ?int $length = null): bool => LaravelHashId::isValid($value, $length));
    }

    protected function registerValidationRules(): void
    {
        $this->app['validator']->extend('hashid', function ($attribute, $value, $parameters) {
            if (! is_string($value)) {
                return false;
            }

            $length = ! empty($parameters[0]) ? (int) $parameters[0] : null;

            return LaravelHashId::isValid($value, $length);
        }, 'The :attribute must be a valid HashId.');
    }
}
