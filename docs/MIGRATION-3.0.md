# Migrating to 3.0 (Todoist API v1)

Version 3.0 moves the library from Todoist REST API v2 to Todoist API v1. Existing methods now use API v1 field names, fetch paginated results, and throw exceptions for HTTP errors.

## Contents

- [Requirements](#requirements)
- [Base URI and authentication](#base-uri-and-authentication)
- [Response field names](#response-field-names)
- [Create and update body differences](#create-and-update-body-differences)
- [List methods and pagination](#list-methods-and-pagination)
- [Errors](#errors)
- [Removed fields](#removed-fields)
- [Projects, folders, workspaces, and archived resources](#projects-folders-workspaces-and-archived-resources)
- [Constructor language](#constructor-language)
- [`updateSection`](#updatesection)
- [Creating comments](#creating-comments)
- [`getAllTasks` filters](#getalltasks-filters)
- [Migration checklist](#migration-checklist)
- [Links](#links)

## Requirements

Use PHP 8.2 or newer with `ext-json`. Composer installs Guzzle `^7.15.2` as a dependency.

```shell
composer require fabian-beiner/todoist-php-api-library:^3.0
```

## Base URI and authentication

The client uses `https://api.todoist.com/api/v1/`. Pass your API token as the first constructor argument.

```php
use FabianBeiner\Todoist\TodoistClient;

$todoist = new TodoistClient('YOUR_API_TOKEN');
```

The constructor trims the token and rejects an empty value. Todoist validates the token when you send a request.

## Response field names

Resource IDs are strings. Keep them as strings when storing or comparing them.

### Tasks (`ItemSyncView`)

| REST v2 | API v1 | Notes |
| --- | --- | --- |
| `is_completed` | `checked` | boolean |
| `created_at` | `added_at` | date-time |
| `creator_id` | `added_by_uid` | string or null |
| `assignee_id` | `responsible_uid` | string or null |
| `assigner_id` | `assigned_by_uid` | string or null |
| `comment_count` | `note_count` | integer |
| `order` | `child_order` | integer; `order_key` is new |
| `url` | — | removed; see [Removed fields](#removed-fields) |
| `id`, `project_id`, `section_id`, `parent_id`, `content`, `description`, `labels`, `priority`, `due`, `duration` | same | IDs are strings |
| — | `user_id`, `is_collapsed`, `is_deleted`, `completed_at`, `completed_by_uid`, `updated_at`, `day_order`, `completed_count`, `postponed_count`, `deadline` | new |

### Projects (`PersonalProjectSyncView` / `WorkspaceProjectSyncView`)

| REST v2 | API v1 | Notes |
| --- | --- | --- |
| `order` | `child_order` | integer; `order_key` is new |
| `is_inbox_project` | `inbox_project` | boolean |
| `comment_count` | — | removed |
| `url` | — | removed |
| `is_team_inbox` | — | removed; workspaces replace it |
| `name`, `color`, `is_favorite`, `view_style`, `parent_id`, `id`, `is_shared` | same | |
| — | `icon`, `creator_uid`, `created_at`, `is_archived`, `is_deleted`, `is_frozen`, `updated_at`, `description`, `public_key`, `access`, `role`, `default_order`, `default_order_key`, `can_assign_tasks`, `can_comment`, `is_collapsed`, `order_key`, `folder_id`, `workspace_id`, `status` | new |

Project endpoints return either a personal project or a workspace project.

### Sections (`SectionSyncView`)

| REST v2 | API v1 | Notes |
| --- | --- | --- |
| `order` | `section_order` | integer; `order_key` is new |
| `id`, `project_id`, `name` | same | |
| — | `description`, `added_at`, `updated_at`, `archived_at`, `is_collapsed`, `is_archived`, `is_deleted`, `user_id` | new |

### Comments (`NoteSyncView`)

| REST v2 | API v1 | Notes |
| --- | --- | --- |
| `attachment` | `file_attachment` | object or null |
| `task_id`, `project_id` | — | not returned on the note; use the task/project you queried |
| `id`, `content`, `posted_at`, `reactions` | same | |
| — | `posted_uid`, `is_deleted` | new |

### Labels (`LabelRestView`)

| REST v2 | API v1 | Notes |
| --- | --- | --- |
| `id`, `name`, `color`, `order`, `is_favorite` | same | |
| — | `order_key` | new |

Shared labels are a paginated list of strings. Collaborators keep `id`, `name`, and `email` and are paginated.

## Create and update body differences

| Method | Create body | Update body |
| --- | --- | --- |
| Tasks | `content` (required); `order`; `description`, `project_id`, `section_id`, `parent_id`, `labels`, `priority`, `due_*`, `assignee_id`, `duration`, `duration_unit`, `deadline_date` | `child_order`; `content`, `description`, `labels`, `priority`, `due_*`, `assignee_id`, `duration`, `duration_unit`, `deadline_date` |
| Projects | `name` (required), `parent_id`, `description`, `color`, `icon`, `is_favorite`, `view_style`, `workspace_id` | `name`, `child_order`, `description`, `color`, `icon`, `is_favorite`, `view_style`, `folder_id` |
| Sections | `name` and `project_id` (required), `order`, `description` | `name` (required by `updateSection()`), `section_order`, `description` |
| Labels | `name` (required); `order`, `color`, `is_favorite` | `name`, `order`, `color`, `is_favorite` |
| Comments | `content` (required); `task_id` or `project_id` (required); `attachment`, `uids_to_notify` | `content` only |
| Shared labels | `name` and `new_name` for rename; `name` for remove | — |

Pass optional fields in the parameter array. Values supplied in required method arguments take precedence. The table covers common migration fields. See the [API references](#links) for the full request schemas.

## List methods and pagination

`getAll*` methods request `limit=200` and follow `next_cursor` until all pages are fetched. A successful call returns a flat array containing the combined results.

Caller-supplied `limit` and `cursor` are ignored. There is no public pagination API; use the Todoist API directly if you need page-level control.

## Errors

With the default client configuration, non-2xx responses throw `FabianBeiner\Todoist\TodoistException`.

- `400`: the API error message when present, otherwise `Bad request`.
- `401` / `403`: invalid or insufficient token.
- `402`: premium feature.
- `404`: resource not found.
- `429`: rate limit message with `Retry-After` when present. The client leaves retry timing to the caller.
- `500` / `502`: server errors.
- Invalid JSON: `TodoistException`.

Keep `false` checks for local validation and catch `TodoistException` for HTTP failures. Methods such as `deleteTask()` return `false` for an empty ID before sending a request. Methods such as `renameSharedLabels()` do the same for an empty name. These operations return `true` after a successful response.

```php
use FabianBeiner\Todoist\TodoistException;

try {
    if ($todoist->deleteTask($taskId) === false) {
        echo 'A task ID is required.' . PHP_EOL;
    }
} catch (TodoistException $e) {
    echo $e->getMessage() . PHP_EOL;
}
```

## Removed fields

- If your application uses the old task or project `url` field, build task links as `https://app.todoist.com/app/task/<id>` and use a URL stored by your application for project links.
- For comments, keep the task or project ID from the request if your application needs it alongside the response.

## Projects, folders, workspaces, and archived resources

`getAllProjects()` returns active personal and workspace projects. `getAllSections()` returns active sections. Use the Todoist API directly for archived projects or sections, completed tasks, or endpoints that manage folders and workspaces.

## Constructor language

The constructor’s `$languageCode` (default `'en'`) is now effective:

- It is the default `due_lang` for `createTask()` and `updateTask()` when `due_string` is present and `due_lang` is absent.
- It is the default `lang` for `getAllTasks(['filter' => ...])` when `lang` is absent.

Explicit `due_lang` and `lang` values win.

## `updateSection`

`updateSection()` has a new optional third parameter:

```php
$todoist->updateSection($sectionId, 'New name', [
    'section_order' => 2,
    'description' => 'Updated description',
]);
```

## Creating comments

The three comment creation methods accept an optional parameter array:

```php
$todoist->createCommentForTask($taskId, 'Looks good', [
    'uids_to_notify' => [123456],
    'attachment' => $attachment, // API v1 attachment object
]);
```

Required values (`content`, `task_id`, or `project_id`) win over the same keys in the optional array. The opposite ID field is removed. `updateComment()` remains content-only because the API v1 update body only accepts `content`.

## `getAllTasks` filters

The old `filter` and `lang` query parameters moved to the API v1 `/tasks/filter` endpoint. The library routes them automatically:

```php
$tasks = $todoist->getAllTasks([
    'filter' => 'today | overdue',
    'lang' => 'de',
]);
```

In filter mode, pass `filter` and optionally `lang`. The client discards `limit` and `cursor` for pagination and throws `InvalidArgumentException` for other parameters. In list mode, it forwards resource selectors such as `project_id`, `section_id`, `parent_id`, `label`, and `ids`, and ignores `lang`.

## Migration checklist

1. Require PHP 8.2+ and `fabian-beiner/todoist-php-api-library:^3.0`.
2. Replace response field accesses using the tables above.
3. Catch `TodoistException` for HTTP errors and keep `false` checks where a method can reject input locally.
4. Use `child_order` for task and project updates and `section_order` for section updates. Keep `order` for task and section creation.
5. Replace `url` usage with the documented task URL pattern or your own stored URL.
6. Move filter calls to `getAllTasks(['filter' => ...])`.
7. Check custom code that depends on comment `task_id`/`project_id`.
8. If you need archived resources, completed tasks, folders, or workspaces, call the API v1 endpoints directly.

## Links

- [Todoist API v1 documentation](https://developer.todoist.com/api/v1/)
- [Todoist OpenAPI specification (JSON)](https://developer.todoist.com/openapi.json)
- [Issue #23: Migrate to Todoist API v1](https://github.com/FabianBeiner/Todoist-PHP-API-Library/issues/23)
- [Changelog](../CHANGELOG.md)
