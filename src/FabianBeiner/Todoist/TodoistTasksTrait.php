<?php

/**
 * Todoist-PHP-API-Library
 * A PHP client library that provides a native interface to the official Todoist REST API.
 *
 * @author  Fabian Beiner <fb@fabianbeiner.de>
 * @license https://opensource.org/licenses/MIT MIT
 *
 * @see     https://github.com/FabianBeiner/Todoist-PHP-API-Library
 */

namespace FabianBeiner\Todoist;

/**
 * Trait TodoistTasksTrait.
 */
trait TodoistTasksTrait
{
    /**
     * Get active tasks.
     *
     * @param array $optionalParameters Possibility to add non-required parameters, see
     *                                  https://developer.todoist.com/rest/v2#get-active-tasks
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool Returns an array containing all user active tasks, or false on failure.
     */
    public function getAllTasks(array $optionalParameters = []): bool|array
    {
        unset($optionalParameters['limit'], $optionalParameters['cursor']);

        if (array_key_exists('filter', $optionalParameters)) {
            $filter = $optionalParameters['filter'];
            unset($optionalParameters['filter']);

            $unsupported = array_diff(array_keys($optionalParameters), ['lang']);
            if ($unsupported !== []) {
                throw new \InvalidArgumentException(sprintf(
                    'Unsupported filter parameters: %s',
                    implode(', ', $unsupported)
                ));
            }

            $optionalParameters['query'] = $filter;
            if (! array_key_exists('lang', $optionalParameters)) {
                $optionalParameters['lang'] = $this->defaultInputLanguage;
            }

            return $this->getAllPages('tasks/filter', $optionalParameters);
        }

        unset($optionalParameters['lang']);

        return $this->getAllPages('tasks', $optionalParameters);
    }

    /**
     * Create a new task.
     *
     * @param string $content            The content of the task.
     * @param array  $optionalParameters Possibility to add non-required parameters, see
     *                                   https://developer.todoist.com/rest/v2#create-a-new-task
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the values of the new task, or false on failure.
     */
    public function createTask(string $content, array $optionalParameters = []): bool|array
    {
        if (! strlen($content)) {
            return false;
        }

        $data = $optionalParameters;
        if (isset($data['due_string']) && ! isset($data['due_lang'])) {
            $data['due_lang'] = $this->defaultInputLanguage;
        }
        $data['content'] = $content;

        /** @var object $result Result of the POST request. */
        $result = $this->post('tasks', $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Get a task.
     *
     * @param string $taskId The ID of the task.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the task data related to the given id, or false on failure.
     */
    public function getTask(string $taskId): bool|array
    {
        if (! $this->validateId($taskId)) {
            return false;
        }

        /** @var object $result Result of the GET request. */
        $result = $this->get('tasks/' . $taskId);

        return $this->handleResponse($result);
    }

    /**
     * Update a task.
     *
     * @param string $taskId             The ID of the task.
     * @param array  $optionalParameters Possibility to add non-required parameters, see
     *                                   https://developer.todoist.com/rest/v2#update-a-task
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool True on success, false on failure.
     */
    public function updateTask(string $taskId, array $optionalParameters = []): bool|array
    {
        if (! $this->validateId($taskId)) {
            return false;
        }

        $data = $optionalParameters;
        if (isset($data['due_string']) && ! isset($data['due_lang'])) {
            $data['due_lang'] = $this->defaultInputLanguage;
        }

        /** @var object $result Result of the POST request. */
        $result = $this->post('tasks/' . $taskId, $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Close a task.
     *
     * @param string $taskId The ID of the task.
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false on failure.
     */
    public function closeTask(string $taskId): bool
    {
        if (! $this->validateId($taskId)) {
            return false;
        }

        /** @var object $result Result of the POST request. */
        $result = $this->post('tasks/' . $taskId . '/close');

        $this->handleResponse($result);

        return true;
    }

    /**
     * Reopen a task.
     *
     * @param string $taskId The ID of the task.
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false on failure.
     */
    public function reopenTask(string $taskId): bool
    {
        if (! $this->validateId($taskId)) {
            return false;
        }

        /** @var object $result Result of the POST request. */
        $result = $this->post('tasks/' . $taskId . '/reopen');

        $this->handleResponse($result);

        return true;
    }

    /**
     * Delete a task.
     *
     * @param string $taskId The ID of the task.
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false on failure.
     */
    public function deleteTask(string $taskId): bool
    {
        if (! $this->validateId($taskId)) {
            return false;
        }

        /** @var object $result Result of the DELETE request. */
        $result = $this->delete('tasks/' . $taskId);

        $this->handleResponse($result);

        return true;
    }
}
