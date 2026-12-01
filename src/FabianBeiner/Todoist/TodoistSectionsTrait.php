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
 * Trait TodoistSectionsTrait.
 */
trait TodoistSectionsTrait
{
    /**
     * Returns an array of all sections.
     *
     * @param string|null $projectId Filter sections by project ID.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all user sections, or false if the ID is invalid.
     */
    public function getAllSections(?string $projectId = null): bool|array
    {
        if ($projectId !== null && $projectId !== '' && ! $this->validateId($projectId)) {
            return false;
        }

        $query = ($projectId === null || $projectId === '') ? [] : ['project_id' => $projectId];

        return $this->getAllPages('sections', $query);
    }

    /**
     * Creates a new section and returns it as an array.
     *
     * @param string $sectionName        The name of the section.
     * @param string $projectId          The project ID this section should belong to.
     * @param array  $optionalParameters Optional parameters, see
     *                                   https://developer.todoist.com/api/v1/ and the
     *                                   create/update body table in docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the values of the new section, or false if the name is empty or the project ID is invalid.
     */
    public function createSection(string $sectionName, string $projectId, array $optionalParameters = []): bool|array
    {
        if (trim($sectionName) === '' || ! $this->validateId($projectId)) {
            return false;
        }

        $data = $optionalParameters;
        $data['name'] = $sectionName;
        $data['project_id'] = $projectId;

        /** @var object $result Result of the POST request. */
        $result = $this->post('sections', $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Returns a single section as an array.
     *
     * @param string $sectionId The ID of the section.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the section data related to the given id, or false if the ID is invalid.
     */
    public function getSection(string $sectionId): bool|array
    {
        if (! $this->validateId($sectionId)) {
            return false;
        }

        /** @var object $result Result of the GET request. */
        $result = $this->get('sections/' . $sectionId);

        return $this->handleResponse($result);
    }

    /**
     * Updates the section for the given ID.
     *
     * @param string $sectionId          The ID of the section.
     * @param string $newSectionName     The new name of the section.
     * @param array  $optionalParameters Optional parameters, see the create/update body table in
     *                                   docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the updated section, or false if the ID or the name is invalid.
     */
    public function updateSection(string $sectionId, string $newSectionName, array $optionalParameters = []): bool|array
    {
        if (trim($newSectionName) === '' || ! $this->validateId($sectionId)) {
            return false;
        }

        $data = $optionalParameters;
        $data['name'] = $newSectionName;

        /** @var object $result Result of the POST request. */
        $result = $this->post('sections/' . $sectionId, $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Deletes a section.
     *
     * @param string $sectionId The ID of the section.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false if the ID is invalid.
     */
    public function deleteSection(string $sectionId): bool
    {
        if (! $this->validateId($sectionId)) {
            return false;
        }

        /** @var object $result Result of the DELETE request. */
        $result = $this->delete('sections/' . $sectionId);

        $this->handleResponse($result);

        return true;
    }
}
