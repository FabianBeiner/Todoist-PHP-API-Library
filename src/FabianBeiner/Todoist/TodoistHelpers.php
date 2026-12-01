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

use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

/**
 * Trait TodoistHelpers.
 */
trait TodoistHelpers
{
    /**
     * Handles the response of a call.
     *
     * @throws TodoistException Exception.
     *
     * @return array The decoded response body.
     */
    final protected function handleResponse(ResponseInterface $response): array
    {
        $statusCode = $response->getStatusCode();
        $content = (string) $response->getBody();

        if ($statusCode === 204) {
            return [];
        }

        if ($statusCode >= 200 && $statusCode < 300) {
            $data = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new TodoistException('The API returned an invalid JSON response.');
            }

            return is_array($data) ? $data : [];
        }

        $error = $this->extractApiError($content);

        switch ($statusCode) {
            case 400:
                throw new TodoistException($error ?? 'Bad request', $statusCode);
            case 401:
            case 403:
                throw new TodoistException('Unable to access the API. Is the API token valid?', $statusCode);
            case 402:
                throw new TodoistException('A non-premium user used a premium-only feature.', $statusCode);
            case 404:
                throw new TodoistException('Resource not found', $statusCode);
            case 429:
                $retryAfter = $response->getHeaderLine('Retry-After');
                $message = $error ?? 'Rate limit exceeded';
                if ($retryAfter !== '') {
                    $message .= sprintf(' Retry after %s seconds.', $retryAfter);
                }
                throw new TodoistException($message, $statusCode);
            case 500:
                throw new TodoistException('An Internal Server Error occurred at Todoists end.', $statusCode);
            case 502:
                throw new TodoistException('An Internal Server Error occurred at Todoists end (Bad Gateway).', $statusCode);
            default:
                throw new TodoistException(sprintf('Unexpected API response (HTTP %d).', $statusCode), $statusCode);
        }
    }

    /**
     * Fetches all pages of a list endpoint.
     *
     * @throws TodoistException Exception.
     *
     * @return array The combined results.
     */
    final protected function getAllPages(string $path, array $query = []): array
    {
        unset($query['cursor']);
        $query = array_merge($query, ['limit' => 200]);

        $results = [];
        $seenCursors = [];

        do {
            $data = $this->handleResponse($this->get($path, ['query' => $query]));
            $page = $data['results'] ?? [];
            if (! is_array($page)) {
                throw new TodoistException('The API returned a malformed "results" field.');
            }
            $results = array_merge($results, $page);
            $cursor = $data['next_cursor'] ?? null;

            if ($cursor !== null && !is_string($cursor)) {
                throw new TodoistException('The API returned a malformed pagination cursor.');
            }

            if ($cursor !== null) {
                if (isset($seenCursors[$cursor])) {
                    throw new TodoistException('The API returned a repeated pagination cursor.');
                }

                $seenCursors[$cursor] = true;
                $query['cursor'] = $cursor;
            }
        } while ($cursor !== null);

        return $results;
    }

    /**
     * Extracts an API error message from a response body.
     */
    private function extractApiError(string $content): ?string
    {
        $data = json_decode($content, true);
        if (!is_array($data)) {
            return null;
        }

        foreach (['error', 'message'] as $key) {
            if (!isset($data[$key]) || !is_string($data[$key])) {
                continue;
            }

            $value = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $data[$key]));
            if ($value === '') {
                continue;
            }

            return strlen($value) > 300 ? substr($value, 0, 300) . '...' : $value;
        }

        return null;
    }

    /**
     * Prepare POST data for Guzzle.
     *
     * @param array $data The POST data as an array.
     *
     * @throws \Exception Exception.
     *
     * @return array Trimmed array with JSON data.
     */
    final protected function preparePostData(array $data = []): array
    {
        array_walk_recursive($data, static function (&$value): void {
            if (is_string($value)) {
                $value = trim($value);
            }
        });

        return array_merge([
            'headers' => [
                'X-Request-Id' => bin2hex(random_bytes(16)),
            ],
        ], [RequestOptions::JSON => $data]);
    }

    /**
     * Validates a non-empty URL-safe ID.
     *
     * @param string|null $validateId The ID to be validated.
     *
     * @return bool True on success, false on failure.
     */
    final protected function validateId(?string $validateId): bool
    {
        return $validateId !== null
            && preg_match('/\A[A-Za-z0-9_-]+\z/', $validateId) === 1;
    }
}
