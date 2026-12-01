[![CI](https://github.com/FabianBeiner/Todoist-PHP-API-Library/actions/workflows/ci.yml/badge.svg)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/actions/workflows/ci.yml) ![GitHub tag (latest by date)](https://img.shields.io/github/v/tag/FabianBeiner/Todoist-PHP-API-Library?style=flat-square) [![Packagist Version](https://img.shields.io/packagist/v/fabian-beiner/todoist-php-api-library?style=flat-square)](https://packagist.org/packages/fabian-beiner/todoist-php-api-library) [![GitHub stars](https://img.shields.io/github/stars/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/stargazers) [![GitHub issues](https://img.shields.io/github/issues/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/issues) [![GitHub license](https://img.shields.io/github/license/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/blob/main/LICENSE)

# PHP Client for Todoist

A PHP client for managing Todoist tasks, projects, sections, comments, and labels through Todoist API v1.

Upgrading from 2.x? See the [3.0 migration guide](docs/MIGRATION-3.0.md).

## Requirements

- PHP 8.2 or newer with `ext-json`
- [Composer](https://getcomposer.org/), which installs Guzzle `^7.15.2` with the library

## Quick start

Install the 3.x release from your project directory.

```shell
composer require fabian-beiner/todoist-php-api-library:^3.0
```

Copy your API token from **Settings → Integrations → Developer** in [Todoist](https://app.todoist.com/app/settings/integrations). Set it as `TODOIST_TOKEN` in the environment where you run PHP.

Save this example as `quickstart.php` in your project directory. It creates a task in your Todoist inbox and prints its content and ID.

```php
<?php

use FabianBeiner\Todoist\TodoistClient;

require __DIR__ . '/vendor/autoload.php';

$token = getenv('TODOIST_TOKEN');
if ($token === false || trim($token) === '') {
    throw new RuntimeException('Set TODOIST_TOKEN before running this script.');
}

$todoist = new TodoistClient($token);
$task = $todoist->createTask('Buy milk', ['due_string' => 'tomorrow']);

echo $task['content'] . ' (' . $task['id'] . ')' . PHP_EOL;
```

```shell
php quickstart.php
```

## Listing and filtering tasks

The `getAll*` methods fetch every page automatically. A successful call returns a flat array.

```php
foreach ($todoist->getAllTasks() as $task) {
    echo $task['content'] . PHP_EOL;
}
```

Use `project_id` to list tasks in one project or `filter` for a Todoist search expression.

```php
$overdue = $todoist->getAllTasks(['filter' => 'overdue', 'lang' => 'en']);
```

In filter mode, `lang` is the only supported extra filter parameter. The library handles `limit` and `cursor` itself.

## Troubleshooting

- If a request fails with HTTP `401` or `403`, check the API token and the account’s access to the resource.
- With the default client configuration, HTTP errors throw `FabianBeiner\Todoist\TodoistException`. Methods that reject empty IDs or other required inputs can still return `false` before sending a request. See the [error handling examples](docs/MIGRATION-3.0.md#errors).

## API reference

Optional parameter arrays pass API v1 fields through to Todoist. Values supplied in required method arguments take precedence.

- [Library methods and examples](https://github.com/FabianBeiner/Todoist-PHP-API-Library/wiki)
- [Todoist API v1 reference](https://developer.todoist.com/api/v1/)
- [Todoist OpenAPI specification (JSON)](https://developer.todoist.com/openapi.json)

## Testing

```shell
composer install
composer test
```

The unit tests run offline. To run the live integration suite, export `TODOIST_TOKEN` for a test account and opt in with `TODOIST_INTEGRATION=1`.

```shell
TODOIST_INTEGRATION=1 vendor/bin/phpunit --group integration
```

Set `TODOIST_SHARED_LABEL` as well to run the shared-label test. The suite creates and deletes real tasks, projects, sections, comments, and labels.

## Contributing

Before opening a pull request, run `vendor/bin/phpunit --exclude-group integration` and `vendor/bin/php-cs-fixer fix --dry-run --diff`. See the [Code of Conduct](CODE_OF_CONDUCT.md) and [contributors](CONTRIBUTORS.md).

## Changelog and license

- [Release history](CHANGELOG.md)
- [MIT license](LICENSE)

This is an independent community project.
