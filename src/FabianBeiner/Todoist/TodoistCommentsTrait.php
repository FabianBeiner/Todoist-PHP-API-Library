<?php

/**
 * Todoist-PHP-API-Library
 * A PHP client library that provides a native interface to the official Todoist API.
 *
 * @author  Fabian Beiner <fb@fabianbeiner.de>
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @see     https://github.com/FabianBeiner/Todoist-PHP-API-Library
 */

namespace FabianBeiner\Todoist;

/**
 * Trait TodoistCommentsTrait.
 */
trait TodoistCommentsTrait
{
    /**
     * Alias for getAllComments('task', $taskId).
     *
     * @param string $taskId The ID of the task.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all comments, or false if the ID is invalid.
     */
    public function getAllCommentsByTask(string $taskId): bool|array
    {
        return $this->getAllComments('task', $taskId);
    }

    /**
     * Alias for getAllComments('project', $projectId).
     *
     * @param string $projectId The ID of the project.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all comments, or false if the ID is invalid.
     */
    public function getAllCommentsByProject(string $projectId): bool|array
    {
        return $this->getAllComments('project', $projectId);
    }

    /**
     * Returns an array of all comments for a given task or project.
     *
     * @param string $commentType Type can be "project" or "task."
     * @param string $typeId      The ID of the project/task.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all comments, or false if the ID is invalid.
     */
    public function getAllComments(string $commentType, string $typeId): bool|array
    {
        $commentType = strtolower($commentType);
        if (! in_array($commentType, ['task', 'project'], true)) {
            throw new \InvalidArgumentException(sprintf('Invalid comment type "%s".', $commentType));
        }

        if (! $this->validateId($typeId)) {
            return false;
        }

        return $this->getAllPages('comments', [$commentType . '_id' => $typeId]);
    }

    /**
     * Alias for createComment('task', $taskId, $comment).
     *
     * @param string $taskId            The ID of the task.
     * @param string $comment           The comment.
     * @param array  $optionalParameters Additional comment fields, see createComment().
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the values of the new comment, or false if the ID or the comment is invalid.
     */
    public function createCommentForTask(string $taskId, string $comment, array $optionalParameters = []): bool|array
    {
        return $this->createComment('task', $taskId, $comment, $optionalParameters);
    }

    /**
     * Alias for createComment('project', $projectId, $comment).
     *
     * @param string $projectId         The ID of the project.
     * @param string $comment           The comment.
     * @param array  $optionalParameters Additional comment fields, see createComment().
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the values of the new comment, or false if the ID or the comment is invalid.
     */
    public function createCommentForProject(string $projectId, string $comment, array $optionalParameters = []): bool|array
    {
        return $this->createComment('project', $projectId, $comment, $optionalParameters);
    }

    /**
     * Creates a new comment on a project or task and returns it as an array.
     *
     * @param string $commentType        Type can be "project" or "task."
     * @param string $typeId             The ID of the project/task.
     * @param string $comment            The comment.
     * @param array  $optionalParameters Additional comment fields; content and the matching
     *                                   task_id/project_id win. See the create/update body
     *                                   table in docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the values of the new comment, or false if the ID or the comment is invalid.
     */
    public function createComment(string $commentType, string $typeId, string $comment, array $optionalParameters = []): bool|array
    {
        $commentType = strtolower($commentType);
        if (! in_array($commentType, ['task', 'project'], true)) {
            throw new \InvalidArgumentException(sprintf('Invalid comment type "%s".', $commentType));
        }

        if (! $this->validateId($typeId) || trim($comment) === '') {
            return false;
        }

        $data = $optionalParameters;
        $data['content'] = $comment;
        $data[$commentType . '_id'] = $typeId;
        unset($data[$commentType === 'task' ? 'project_id' : 'task_id']);

        /** @var object $result Result of the POST request. */
        $result = $this->post('comments', $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Returns a single comment as an array.
     *
     * @param string $commentId The ID of the comment.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the values of the comment, or false on failure.
     */
    public function getComment(string $commentId): bool|array
    {
        if (! $this->validateId($commentId)) {
            return false;
        }

        /** @var object $result Result of the GET request. */
        $result = $this->get('comments/' . $commentId);

        return $this->handleResponse($result);
    }

    /**
     * Updates a comment.
     *
     * @param string $commentId The ID of the comment.
     * @param string $content   The new content of the comment.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the updated comment, or false if the ID or the content is invalid.
     */
    public function updateComment(string $commentId, string $content): bool|array
    {
        if (trim($content) === '' || ! $this->validateId($commentId)) {
            return false;
        }

        /** @var object $result Result of the POST request. */
        $result = $this->post('comments/' . $commentId, $this->preparePostData(['content' => $content]));

        return $this->handleResponse($result);
    }

    /**
     * Deletes a comment.
     *
     * @param string $commentId The ID of the comment.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false if the ID is invalid.
     */
    public function deleteComment(string $commentId): bool
    {
        if (! $this->validateId($commentId)) {
            return false;
        }

        /** @var object $result Result of the DELETE request. */
        $result = $this->delete('comments/' . $commentId);

        $this->handleResponse($result);

        return true;
    }
}
