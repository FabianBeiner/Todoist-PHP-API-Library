# Migrating to 3.0 (Todoist API v1)

Version 3.0.0 moves this library from the retired Todoist REST API v2 to the unified Todoist API v1. The public method set stays the same, but many response field names, list return shapes, and error semantics changed.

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

- PHP >= 8.2
- Guzzle ^7.15.2
- `composer require fabian-beiner/todoist-php-api-library:^3.0`

## Base URI and authentication

The client now uses `https://api.todoist.com/api/v1/`. You still create it the same way:

```php
use FabianBeiner\Todoist\TodoistClient;

$Todoist = new TodoistClient('YOUR_API_TOKEN');
```

The constructor accepts any non-empty token. The previous 40-character length check was removed.

## Response field names

All IDs are strings. The tables below list the fields that changed.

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
| `url` | — | removed; see task URLs below |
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
| Projects | `name` (required); `parent_id`; `description`, `color`, `icon`, `is_favorite`, `view_style`, `workspace_id` | `child_order`, `description`, `color`, `icon`, `is_favorite`, `view_style`, `folder_id`; `parent_id` is not in the update body |
| Sections | `name`, `project_id` (required); `order`; `description` | `section_order`; `description` |
| Labels | `name` (required); `order`, `color`, `is_favorite` | `name`, `order`, `color`, `is_favorite` |
| Comments | `content` (required); `task_id` or `project_id` (required); `attachment`, `uids_to_notify` | `content` only |
| Shared labels | `name` and `new_name` for rename; `name` for remove | — |

Pass the fields you need through the optional parameter array. Required values win.

## List methods and pagination

`getAll*` methods now request `limit=200` and follow `next_cursor` until all pages are fetched. They return a flat array, never the API’s `{results, next_cursor}` envelope.

Caller-supplied `limit` and `cursor` are ignored. There is no public pagination API; use the Todoist API directly if you need page-level control.

## Errors

Non-2xx responses throw `FabianBeiner\Todoist\TodoistException`.

- `400`: the API error message when present, otherwise `Bad request`.
- `401` / `403`: invalid or insufficient token.
- `402`: premium feature.
- `404`: resource not found.
- `429`: rate limit message; `Retry-After` is included when present. This is best-effort because the OpenAPI document only describes 429 on template/import endpoints.
- `500` / `502`: server errors.
- Invalid JSON: `TodoistException`.

The bool-returning methods (`delete*`, `closeTask`, `reopenTask`, `renameSharedLabels`, `removeSharedLabels`) return `true` on `204` and throw on HTTP errors. They no longer return `false` on HTTP errors.

## Removed fields

- Tasks and projects no longer return `url`. For a task, the documented web URL is `https://app.todoist.com/app/task/<id>`. The API v1 notes do not document a project URL pattern, so no project URL is prescribed here.
- Comments no longer return `task_id` or `project_id`. Use the task or project you queried.
- The old order fields (`order`) were replaced by `child_order` (tasks/projects) and `section_order` (sections).

## Projects, folders, workspaces, and archived resources

`getAllProjects()` returns active personal and workspace projects. Folders and workspaces are new API v1 concepts and are not exposed by this library.

`getAllProjects()` and `getAllSections()` return active resources. The API v1 endpoints for archived projects/sections and completed tasks are not exposed by this library; call them directly if you need them.

## Constructor language

The constructor’s `$languageCode` (default `'en'`) is now effective:

- It is the default `due_lang` for `createTask()` and `updateTask()` when `due_string` is present and `due_lang` is absent.
- It is the default `lang` for `getAllTasks(['filter' => ...])` when `lang` is absent.

Explicit `due_lang` and `lang` values win.

## `updateSection`

`updateSection()` has a new optional third parameter:

```php
$Todoist->updateSection($sectionId, 'New name', [
    'section_order' => 2,
    'description' => 'Updated description',
]);
```

## Creating comments

The three comment creation methods accept an optional parameter array:

```php
$Todoist->createCommentForTask($taskId, 'Looks good', [
    'uids_to_notify' => [123456],
    'attachment' => $attachment, // API v1 attachment object
]);
```

Required values (`content`, `task_id`, or `project_id`) win over the same keys in the optional array. The opposite ID field is removed. `updateComment()` remains content-only because the API v1 update body only accepts `content`.

## `getAllTasks` filters

The old `filter` and `lang` query parameters moved to the API v1 `/tasks/filter` endpoint. The library routes them automatically:

```php
$tasks = $Todoist->getAllTasks([
    'filter' => 'today | overdue',
    'lang' => 'de',
]);
```

In filter mode only `filter` and `lang` are supported; other parameters throw `InvalidArgumentException`. Without `filter`, `getAllTasks()` passes through all other parameters (for example `project_id`, `section_id`, `parent_id`, `label`, and `ids`) and ignores `lang`.

## Migration checklist

1. Require PHP 8.2+ and `fabian-beiner/todoist-php-api-library:^3.0`.
2. Replace response field accesses using the tables above.
3. Remove `false` checks from bool-returning methods and catch `TodoistException` instead.
4. Use `child_order`/`section_order` for updates; keep `order` for task and section creates. See the body table above.
5. Replace `url` usage with the documented task URL pattern or your own stored URL.
6. Move filter calls to `getAllTasks(['filter' => ...])`.
7. Check custom code that depends on comment `task_id`/`project_id`.
8. If you need archived resources, completed tasks, folders, or workspaces, call the API v1 endpoints directly.

## Links

- [Todoist API v1 documentation](https://developer.todoist.com/api/v1/)
- [Todoist OpenAPI document](https://developer.todoist.com/openapi.json)
- [Issue #23: Migrate to Todoist API v1](https://github.com/FabianBeiner/Todoist-PHP-API-Library/issues/23)
- [Changelog](../CHANGELOG.md)
