[![CI](https://github.com/FabianBeiner/Todoist-PHP-API-Library/actions/workflows/ci.yml/badge.svg)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/actions/workflows/ci.yml) ![GitHub tag (latest by date)](https://img.shields.io/github/v/tag/FabianBeiner/Todoist-PHP-API-Library?style=flat-square) [![Packagist Version](https://img.shields.io/packagist/v/fabian-beiner/todoist-php-api-library?style=flat-square)](https://packagist.org/packages/fabian-beiner/todoist-php-api-library) [![GitHub stars](https://img.shields.io/github/stars/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/stargazers) [![GitHub issues](https://img.shields.io/github/issues/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/issues) [![GitHub license](https://img.shields.io/github/license/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/blob/main/LICENSE)

# PHP Client for Todoist

**A PHP client library that provides a native interface to the official [Todoist API (v1)](https://developer.todoist.com/api/v1/).**

- Tasks, projects, sections, comments, and labels
- Automatic cursor pagination: every `getAll*` method returns one flat array
- Full pass-through of API v1 parameters, including task filters
- Non-2xx responses throw `FabianBeiner\Todoist\TodoistException`

## Requirements

- [PHP](https://php.net/) >= 8.2 with `ext-json`
- [Guzzle](https://github.com/guzzle/guzzle) ^7.15.2 (installed automatically by Composer)

## Installation

The recommended way is using **[Composer](https://getcomposer.org/)**. If you don’t have Composer installed, follow the [installation instructions](https://getcomposer.org/doc/00-intro.md#installation-linux-unix-macos).

Once you have installed Composer, execute the following command in your project root to install this library:

```shell
composer require fabian-beiner/todoist-php-api-library:^3.0
```

Finally, include the autoloader in your project:

```php
require __DIR__ . '/vendor/autoload.php';
```

## Usage

Create a client with your API token:

```php
use FabianBeiner\Todoist\TodoistClient;

$todoist = new TodoistClient('YOUR_API_TOKEN');
```

Create a task. Optional parameters follow the [API v1 body fields](https://developer.todoist.com/api/v1/); the [migration guide](docs/MIGRATION-3.0.md) lists the supported create and update fields.

```php
$task = $todoist->createTask('Buy milk', [
    'project_id' => '1234567890',
    'due_string' => 'tomorrow',
]);
```

The `getAll*` methods follow pagination for you and return a flat array:

```php
$tasks = $todoist->getAllTasks(['project_id' => '1234567890']);

foreach ($tasks as $task) {
    echo $task['content'] . PHP_EOL;
}
```

Filter tasks with the API v1 filter syntax:

```php
$overdue = $todoist->getAllTasks(['filter' => 'overdue', 'lang' => 'en']);
```

Non-2xx responses throw a `TodoistException`:

```php
use FabianBeiner\Todoist\TodoistException;

try {
    $todoist->getTask('does-not-exist');
} catch (TodoistException $e) {
    echo $e->getMessage(); // "Resource not found"
}
```

Please look at the [Wiki](https://github.com/FabianBeiner/Todoist-PHP-API-Library/wiki) for the full method reference and more examples.

## Migrating from 2.x

Version 3.0 uses the unified Todoist API v1. The REST API v2 is no longer used. See [docs/MIGRATION-3.0.md](docs/MIGRATION-3.0.md) for the field mapping, pagination behavior, error handling, removed fields, and migration examples.

## Obtain your API token

[Click here](https://app.todoist.com/app/settings/integrations) to find your API token at the bottom of that page.

If the link doesn’t work, open the [Todoist web app](https://app.todoist.com/app/), click on your profile image/icon, select “Settings,” then “Integrations.”

## Testing

```shell
composer install
composer test
```

The default suite runs offline. Live integration tests are opt-in and use a real Todoist account:

```shell
TODOIST_TOKEN=... TODOIST_INTEGRATION=1 vendor/bin/phpunit --group integration
```

Set `TODOIST_SHARED_LABEL` as well to run the shared-label test. Use a test account: the suite creates and deletes real tasks, projects, sections, comments, and labels.

## Contributing

Contributions are welcome. Before opening a pull request:

1. Run `vendor/bin/phpunit --exclude-group integration` and `vendor/bin/php-cs-fixer fix --dry-run`.
2. Follow the [Code of Conduct](CODE_OF_CONDUCT.md).
3. Keep commit messages meaningful and focused.

Thanks! 🙇

## Changelog

👉 [CHANGELOG.md](CHANGELOG.md)

## License

👉 [LICENSE](LICENSE)

## Disclaimer

The project is not created by, affiliated with, or supported by Doist. 😢
