# ByTIC Migrations

A ByTIC migration wrapper for [Phinx](https://phinx.org/) and
[Doctrine Migrations](https://www.doctrine-project.org/projects/migrations.html)
(used by Symfony).

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/migrations.svg?style=flat-square)](https://packagist.org/packages/bytic/migrations)
[![Latest Stable Version](https://poser.pugx.org/bytic/migrations/v/stable)](https://packagist.org/packages/bytic/migrations)
[![Latest Unstable Version](https://poser.pugx.org/bytic/migrations/v/unstable)](https://packagist.org/packages/bytic/migrations)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/migrations.svg?style=flat-square)](https://packagist.org/packages/bytic/migrations)

[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/migrations.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/migrations)
[![StyleCI](https://styleci.io/repos/191731178/shield?branch=master)](https://styleci.io/repos/227572333)

## Requirements

PHP 8.1 or later (8.2 for the current dependencies of Phinx), Phinx 0.16.12 and Doctrine Migrations 3.10 are required.
Symfony Console 6.4, 7 and 8 are supported. Symfony 8 requires PHP 8.4 or later.
Older PHP, Phinx and ByTIC dependency versions require an earlier package release.

## Installation

```sh
composer require bytic/migrations
```

Register `ByTIC\Migrations\MigrationsServiceProvider` with the application and
configure the migration paths and database environments through the
`migrations` application configuration. Without application configuration,
the package detects `database/migrations` and `database/seeds` under the
application base path and reads database settings from `DB_ADAPTER`, `DB_HOST`,
`DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`.

```sh
php vendor/bin/bytic migrations:create CreateUsers
php vendor/bin/bytic migrations:migrate
```

### Providers

Existing configurations continue to use Phinx. Set `providers` to an ordered
list to run either or both providers, and `default_provider` to select where
new migrations are generated. With a single provider, it is the default;
with multiple providers, the default is Phinx unless explicitly set.

```php
return [
    'providers' => ['phinx', 'doctrine'],
    'default_provider' => 'doctrine',

    // Existing Phinx paths and environments:
    'paths' => ['migrations' => ['/app/database/migrations'], 'seeds' => []],
    'environments' => [
        'default_environment' => 'local',
        'local' => [
            'adapter' => 'mysql', 'host' => 'localhost', 'name' => 'app',
            'user' => 'app', 'pass' => getenv('DB_PASSWORD'),
        ],
    ],

    'doctrine' => [
        'connection' => [
            'driver' => 'pdo_mysql', 'host' => 'localhost', 'dbname' => 'app',
            'user' => 'app', 'password' => getenv('DB_PASSWORD'),
        ],
        'migrations' => [
            'migrations_paths' => ['App\\DoctrineMigrations' => '/app/database/doctrine-migrations'],
        ],
    ],
];
```

Create the Doctrine directory before running migrations. Doctrine accepts
standard DBAL connection parameters and Doctrine Migrations configuration
options. Use separate directories and metadata tables; the default Doctrine
table is `doctrine_migration_versions`, distinct from Phinx's `phinxlog`.
Point both connections at the same database if migrations depend on each other.
Each provider applies its own pending migrations in the configured provider
order, not global timestamp order; a failure stops subsequent providers. Their
histories are not converted or synchronized. Run `migrations:create` without
a name for Doctrine, which generates its own versioned class name. For Phinx,
continue to pass a CamelCase name. Use `--no-interaction` for unattended runs.

The generated Phinx configuration is cached in
`bootstrap/cache/migrations.php`. Delete this file after changing migration
configuration or database settings. It can contain database credentials, so
keep it out of version control and restrict access to the cache directory.

## Development

Install dependencies with `composer install` and run the test suite with
`composer test`. The tests require the PDO SQLite extension.

