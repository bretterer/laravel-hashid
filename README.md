# Laravel Hashid

Generate and use HashIds for your Laravel models, just like native ULIDs and UUIDs.

![Latest Version on Packagist](https://img.shields.io/packagist/v/bretterer/laravel-hashid.svg?style=flat-square)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/bretterer/laravel-hashid/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/bretterer/laravel-hashid/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/bretterer/laravel-hashid/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/bretterer/laravel-hashid/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/bretterer/laravel-hashid.svg?style=flat-square)](https://packagist.org/packages/bretterer/laravel-hashid)


This package allows you to generate and use HashIds for your Laravel models, just like native ULIDs and UUIDs. It is easy to integrate and works seamlessly with Laravel's Eloquent models.



## Installation

Install via composer:

```bash
composer require bretterer/laravel-hashid
```

## Usage

### 1. Add the Trait to Your Model

```php
use Bretterer\LaravelHashId\Traits\HasHashIds;

class User extends Model
{
	use HasHashIds;
	// ...
}
```

### 2. Use HashId Columns in Migrations

```php
Schema::create('users', function ($table) {
	$table->hashId('id', 16)->primary();
	$table->string('name');
});

Schema::create('posts', function ($table) {
	$table->hashId('id', 16)->primary();
	$table->foreignHashId('user_id')->constrained('users');
	$table->string('title');
});
```

### 3. Creating Models

```php
$user = User::create(['name' => 'Alice']);
echo $user->id; // 16-character base62 HashId

$post = Post::create(['user_id' => $user->id, 'title' => 'Hello']);
```

### 4. Custom Prefixes

```php
class PrefixedUser extends Model {
	use HasHashIds;
	public function idPrefix(): string { return 'usr'; }
}

$user = PrefixedUser::create(['name' => 'Dave']);
echo $user->id; // usr_XXXXXXXXXXXXXXXX
```

A prefixed id is longer than 16 characters, so size its columns with the same prefix. Every column macro takes an optional `prefix` argument and adds the prefix and separator to the length (`usr` + `_` + 16 = 20):

```php
Schema::create('prefixed_users', function ($table) {
	$table->hashId(prefix: 'usr')->primary();          // char(20)
});

Schema::create('posts', function ($table) {
	$table->hashId()->primary();                        // char(16)
	$table->foreignHashId('user_id', prefix: 'usr')     // char(20)
		->constrained('prefixed_users');
	$table->hashIdMorphs('commentable', prefix: 'cmt'); // commentable_id char(20)
});
```

`hashIdMorphs` and `nullableHashIdMorphs` also take a `length` argument. `LaravelHashId::columnLength('usr')` returns the length if you need it elsewhere, and `LaravelHashId::DEFAULT_LENGTH` and `LaravelHashId::PREFIX_SEPARATOR` hold the defaults the generator uses.

### 5. HashId Generator

```php
use Bretterer\LaravelHashId\LaravelHashId;

$generator = new LaravelHashId();
$hashId = $generator->generate(16); // Random HashId
$hashIdFromValue = $generator->generateFromValue('value', 'salt', 16); // HashId from value
```

## Static Analysis

The package ships a PHPStan stub declaring the Blueprint macros (`hashId()` returns a `ColumnDefinition`, `foreignHashId()` a `ForeignIdColumnDefinition`, and so on), so chained calls like `->constrained()` type-check without annotations in your app.

With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) it is loaded automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/bretterer/laravel-hashid/extension.neon
```

For IDE autocompletion, [Laravel IDE Helper](https://github.com/barryvdh/laravel-ide-helper)'s `php artisan ide-helper:generate` picks up the macros.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.


## Credits

- [Brian Retterer](https://github.com/bretterer)
- [All Contributors](../../contributors)
- Special thanks to [Spatie](https://spatie.be/open-source) for their excellent Laravel package skeleton project.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
