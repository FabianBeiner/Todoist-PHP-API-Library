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
 * Trait TodoistProjectsTrait.
 */
trait TodoistProjectsTrait
{
    /**
     * Returns an array containing all user projects.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all active user projects.
     */
    public function getAllProjects(): bool|array
    {
        return $this->getAllPages('projects');
    }

    /**
     * Creates a new project and returns it as an array.
     *
     * @param string $projectName        The name of the new project.
     * @param array  $optionalParameters Optional parameters, see
     *                                   https://developer.todoist.com/api/v1/ and the
     *                                   create/update body table in docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the values of the new project, or false if the name is empty.
     */
    public function createProject(string $projectName, array $optionalParameters = []): bool|array
    {
        if (trim($projectName) === '') {
            return false;
        }

        $data = $optionalParameters;
        $data['name'] = $projectName;

        /** @var object $result Result of the POST request. */
        $result = $this->post('projects', $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Returns an array containing a project object related to the given ID.
     *
     * @param string $projectId The ID of the project.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the project data related to the given id, or false if the ID is invalid.
     */
    public function getProject(string $projectId): bool|array
    {
        if (! $this->validateId($projectId)) {
            return false;
        }

        /** @var object $result Result of the GET request. */
        $result = $this->get('projects/' . $projectId);

        return $this->handleResponse($result);
    }

    /**
     * Updates the project for the given ID.
     *
     * @param string $projectId          The ID of the project.
     * @param array  $optionalParameters Optional parameters, see
     *                                   https://developer.todoist.com/api/v1/ and the
     *                                   create/update body table in docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the updated project, or false if the ID is invalid.
     */
    public function updateProject(string $projectId, array $optionalParameters = []): bool|array
    {
        if (! $this->validateId($projectId)) {
            return false;
        }

        /** @var object $result Result of the POST request. */
        $result = $this->post('projects/' . $projectId, $this->preparePostData($optionalParameters));

        return $this->handleResponse($result);
    }

    /**
     * Deletes a project.
     *
     * @param string $projectId The ID of the project.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false if the ID is invalid.
     */
    public function deleteProject(string $projectId): bool
    {
        if (! $this->validateId($projectId)) {
            return false;
        }

        /** @var object $result Result of the DELETE request. */
        $result = $this->delete('projects/' . $projectId);

        $this->handleResponse($result);

        return true;
    }

    /**
     * Returns an array containing all collaborators of a shared project.
     *
     * @param string $projectId The ID of the project.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all collaborators of a shared project, or false if the ID is invalid.
     */
    public function getAllCollaborators(string $projectId): bool|array
    {
        if (! $this->validateId($projectId)) {
            return false;
        }

        return $this->getAllPages('projects/' . $projectId . '/collaborators');
    }
}
