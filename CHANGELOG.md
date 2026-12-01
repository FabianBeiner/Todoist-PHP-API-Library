# Changelog

Notable changes to the Todoist PHP client.

## 3.0.2 - 2026-12-01

### Fixed

- Whitespace-only task content, comment text, project names, label names, and section names are rejected locally with `false` instead of being sent as empty strings.
- `getAllSections()` validates a non-empty project ID and returns `false` for invalid values before sending a request.

## 3.0.1 - 2026-12-01

### Changed

- `TodoistException::getCode()` now carries the HTTP status for API error responses.

### Fixed

- Resource IDs are limited to URL-safe characters, so traversal-shaped IDs cannot re-target requests.
- Upstream error text is stripped of control characters and capped at 300 bytes.
- Tokens containing control characters are rejected without echoing them.
- A non-string pagination cursor throws `TodoistException` instead of `TypeError`.

## 3.0.0 - 2026-12-01

### Breaking Changes

- Migrated to Todoist API v1. See the [migration guide](docs/MIGRATION-3.0.md) for renamed and removed response fields.
- Successful list calls return a flat array containing every page. The client manages `limit` and `cursor`.
- With the default configuration, HTTP errors throw `TodoistException`. Methods that reject input locally can still return `false`.
- Requires PHP 8.2 or newer.

### Added

- Optional API v1 parameters for `updateSection()` and the three comment creation methods.
- Support for the task filter endpoint through `getAllTasks(['filter' => ...])`.
- The constructor’s language setting supplies defaults for `due_lang` and filter `lang`.
- HTTP `429` errors include `Retry-After` when Todoist sends it.

### Changed

- Updated dependencies to Guzzle `^7.15.2` and PHPUnit `^11.5`.
- Configured GitHub Actions to run the offline suite. Live integration tests are opt-in.

### Fixed

- Malformed list responses (non-array `results`) throw `TodoistException` instead of a `TypeError`.
- Mixed-case language codes (`pt_BR`, `zh_CN`, `zh_TW`) are preserved; unknown codes fall back to `en`.

### Removed

- REST v2 parameter allowlists. Optional API v1 fields now pass through to Todoist.
- The 40-character token check.
- Travis CI, StyleCI, and Scrutinizer configuration.

## 2.0.1 - 2022-12-20
### Changed
- Fixed `getAllSections` to use `projectId` correctly. _(Thanks, @GoldcarrotYamil)_

## 2.0.0 - 2022-11-25
### Changed
- Updated the library to work with v2 API. _(Thanks, @Valkyrie00)_
- Removed PHP 7.x support (EOL), prepared for PHP 8.2.
- Improved tests.
- Some more code cleanups and fixes.

## 1.1.1 - 2022-08-11
### Changed
- Updated dependencies (Guzzle & PHPUnit) to latest versions.
- Removed deprecated FILTER_SANITIZE_STRING. _(Thanks, @dvdheiden)_

## 1.1.0 - 2021-01-09
### Changed
- Updated dependencies (Guzzle & PHPUnit) to latest versions. _(Thanks, @vdhicts)_

## 1.0.1 - 2020-11-22
### Changed
- Reintroduced the possibility to pass on Guzzle Configuration as a third parameter to the constructor (`new TodoistClient(string $apiToken, string $languageCode = 'en', array $guzzleConf = [])`).

## 1.0.0 - 2020-01-02
**This version is finally compatible with every available endpoint of the official REST API. Please check out the Wiki for more information on the methods, and many examples.**

### Changed
- Heavily updated the code. This might have introduced a few breaking changes, but I am currently not sure. 🤷‍
- Improved almost everything, and added the Section endpoints.

## 0.8.2 - 2020-01-01
### Changed
- `getAllTasks` has now an optional ID for a project.
- Updated Composer packages.

## 0.8.1 - 2019-11-28
### Fixed
- There was a typo in the endpoint of the reopen method.
### Changed
- Some coding style changes, updated *.md & Dot files etc.
- Updated Composer packages.

## 0.8.0 - 2019-07-19
- _Changelog missing. Sorry!_

## 0.7.1 - 2018-05-29
### Fixed
- Updated some calls to use right method.

## 0.7.0 - 2018-03-22
### Changed
- Merged the latest version from @balazscsaba2006.
- Updated some coding style settings.

## 0.6.0 - 2018-03-06
### Changed
- Improved the code quality overall.
- Added a helper function from @balazscsaba2006.
- Enabled GZIP.
- Requires PHP 7.x.
- Some more smaller improvements.

## 0.5.0 - 2018-03-02
### Changed
- Improved the code of old Traits.
- Added `TodoistProjectsTrait.php` from @balazscsaba2006.
- Implemented all the Projects endpoints.

## 0.4.0 - 2017-11-14
### Added
- Implemented all the Comments endpoints.

## 0.3.1 - 2017-11-11
### Changed
- Removed ramsey/uuid.

## 0.3.0 - 2017-11-11
### Added
- Implemented all the Labels endpoints.

## 0.2.0 - 2017-11-11
### Changed
- Yeah, I rewrote this thingy.
- Implemented all the Projects endpoints.

## 0.1.0 - 2014-12-21
### Added
- Started to code this library.
- Implemented loginUser() to log in a user.
- Aliased loginUser() as getUserDetails(), because that’s what it does. ;)
- Implemented testToken() to check if the internally set token is valid.
- Implemented static getTimezones(), which returns all the different time zones Todoist supports.
- Implemented static registerUser() to register a user.
- Implemented static deleteUser() to delete a user. But be warned: This API(!) is buggy, because there is currently no way to check if the call really work, as the API returns “ok” all the time.
