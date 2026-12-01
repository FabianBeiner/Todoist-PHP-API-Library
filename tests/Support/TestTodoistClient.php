<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Support;

use FabianBeiner\Todoist\TodoistClient;
use Psr\Http\Message\ResponseInterface;

final class TestTodoistClient extends TodoistClient
{
    public function response(ResponseInterface $response): array
    {
        return $this->handleResponse($response);
    }

    public function pages(string $path, array $query = []): array
    {
        return $this->getAllPages($path, $query);
    }

    public function id(?string $id): bool
    {
        return $this->validateId($id);
    }
}
