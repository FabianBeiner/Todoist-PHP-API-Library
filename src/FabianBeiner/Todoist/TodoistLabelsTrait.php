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
 * Trait TodoistLabelsTrait.
 */
trait TodoistLabelsTrait
{
    /**
     * Returns an array containing all user labels.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all user labels.
     */
    public function getAllLabels(): bool|array
    {
        return $this->getAllPages('labels');
    }

    /**
     * Creates a new label and returns its object as array.
     *
     * @param string $labelName          The name of the label.
     * @param array  $optionalParameters Optional parameters, see
     *                                   https://developer.todoist.com/api/v1/ and the
     *                                   create/update body table in docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the values of the new label, or false if the name is empty.
     */
    public function createLabel(string $labelName, array $optionalParameters = []): bool|array
    {
        if (trim($labelName) === '') {
            return false;
        }

        $data = $optionalParameters;
        $data['name'] = $labelName;

        /** @var object $result Result of the POST request. */
        $result = $this->post('labels', $this->preparePostData($data));

        return $this->handleResponse($result);
    }

    /**
     * Returns a label by ID.
     *
     * @param string $labelId The ID of the label.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing the label data related to the given id, or false if the ID is invalid.
     */
    public function getLabel(string $labelId): bool|array
    {
        if (! $this->validateId($labelId)) {
            return false;
        }

        /** @var object $result Result of the GET request. */
        $result = $this->get('labels/' . $labelId);

        return $this->handleResponse($result);
    }

    /**
     * Updates a label.
     *
     * @param string $labelId            The ID of the label.
     * @param array  $optionalParameters Optional parameters, see
     *                                   https://developer.todoist.com/api/v1/ and the
     *                                   create/update body table in docs/MIGRATION-3.0.md.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return array|bool An array containing the updated label, or false if the ID is invalid.
     */
    public function updateLabel(string $labelId, array $optionalParameters = []): bool|array
    {
        if (! $this->validateId($labelId)) {
            return false;
        }

        /** @var object $result Result of the POST request. */
        $result = $this->post('labels/' . $labelId, $this->preparePostData($optionalParameters));

        return $this->handleResponse($result);
    }

    /**
     * Delete a label.
     *
     * @param string $labelId The ID of the label.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return bool True on success, false if the ID is invalid.
     */
    public function deleteLabel(string $labelId): bool
    {
        if (! $this->validateId($labelId)) {
            return false;
        }

        /** @var object $result Result of the DELETE request. */
        $result = $this->delete('labels/' . $labelId);

        $this->handleResponse($result);

        return true;
    }

    /**
     * Returns an array containing all shared labels.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return array|bool An array containing all shared labels.
     */
    public function getAllSharedLabels(): bool|array
    {
        return $this->getAllPages('labels/shared');
    }

    /**
     * Renames all instances of a shared label.
     *
     * @param string $sharedLabelName    The name of the existing label to rename.
     * @param string $newSharedLabelName The new name for the label.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return bool True on success, false if a name is empty.
     */
    public function renameSharedLabels(string $sharedLabelName, string $newSharedLabelName): bool
    {
        if (trim($sharedLabelName) === '' || trim($newSharedLabelName) === '') {
            return false;
        }

        $postData = $this->preparePostData([
            'name' => $sharedLabelName,
            'new_name' => $newSharedLabelName,
        ]);

        /** @var object $result Result of the POST request. */
        $result = $this->post('labels/shared/rename', $postData);

        $this->handleResponse($result);

        return true;
    }

    /**
     * Removes all instances of a shared label.
     *
     * @param string $sharedLabelName The name of the label to remove.
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \Exception
     *
     * @return bool True on success, false if the name is empty.
     */
    public function removeSharedLabels(string $sharedLabelName): bool
    {
        if (trim($sharedLabelName) === '') {
            return false;
        }

        $postData = $this->preparePostData(['name' => $sharedLabelName]);

        /** @var object $result Result of the POST request. */
        $result = $this->post('labels/shared/remove', $postData);

        $this->handleResponse($result);

        return true;
    }
}
