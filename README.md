[![CI](https://github.com/FabianBeiner/Todoist-PHP-API-Library/actions/workflows/ci.yml/badge.svg)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/actions/workflows/ci.yml) ![GitHub tag (latest by date)](https://img.shields.io/github/v/tag/FabianBeiner/Todoist-PHP-API-Library?style=flat-square) [![GitHub stars](https://img.shields.io/github/stars/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/stargazers) [![GitHub forks](https://img.shields.io/github/forks/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/network) [![GitHub issues](https://img.shields.io/github/issues/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/issues) [![GitHub license](https://img.shields.io/github/license/FabianBeiner/Todoist-PHP-API-Library?style=flat-square)](https://github.com/FabianBeiner/Todoist-PHP-API-Library/blob/main/LICENSE)

# PHP Client for Todoist

**This repository contains a PHP client library that provides a native interface to the official [Todoist API (v1)](https://developer.todoist.com/api/v1/).**

## Requirements

- [PHP](https://php.net/): >=8.2
- [Guzzle](https://github.com/guzzle/guzzle): ^7.15.2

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

```php
$Todoist = new FabianBeiner\Todoist\TodoistClient('YOUR_API_TOKEN');
```

[Please look at the Wiki of this project.](https://github.com/FabianBeiner/Todoist-PHP-API-Library/wiki) It contains a list of all available methods and related usage examples.

## Migrating from 2.x

Version 3.0 uses the unified Todoist API v1. The REST API v2 is no longer used. See [docs/MIGRATION-3.0.md](docs/MIGRATION-3.0.md) for the field mapping, pagination behavior, error handling, removed fields, and migration examples.

## Obtain your API token

[Click here](https://app.todoist.com/app/settings/integrations) to find your API token at the bottom of that page.

If the link doesn’t work, open the [Todoist web app](https://app.todoist.com/app/), click on your profile image/icon, select “Settings,” then “Integrations.”

## Changelog

👉 [CHANGELOG.md](https://github.com/FabianBeiner/Todoist-PHP-API-Library/blob/main/CHANGELOG.md)

## Contributing

I’d be happy if you contributed to this library. Please follow the existing coding style and use proper comments in your commit message. Thanks! 🙇

## License

👉 [LICENSE](https://github.com/FabianBeiner/Todoist-PHP-API-Library/blob/main/LICENSE)

## Disclaimer

The project is not created by, affiliated with, or supported by Doist. 😢
