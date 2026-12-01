<?php

declare(strict_types=1);

namespace FabianBeiner\Todoist\Tests\Integration;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;

/**
 * Class TodoistProjectTest.
 */
#[Group('integration')]
class TodoistProjectTest extends AbstractIntegrationTestCase
{
    /**
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return string ID of the created project.
     */
    public function testCreateProject(): string
    {
        $createProject = self::$Todoist->createProject(self::$testName);

        $this->assertArrayHasKey('name', $createProject);
        $this->assertEquals(self::$testName, $createProject['name']);

        return $createProject['id'];
    }

    /**
     *
     * @param $projectId
     *
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateProject')]
    public function testGetProject($projectId)
    {
        $project = self::$Todoist->getProject($projectId);
        $this->assertArrayHasKey('name', $project);
        $this->assertEquals($projectId, $project['id']);
    }

    /**
     * @throws \FabianBeiner\Todoist\TodoistException
     * @throws \GuzzleHttp\Exception\GuzzleException
     *
     * @return void
     */
    public function testGetAllProjects(): void
    {
        $allProjects = self::$Todoist->getAllProjects();
        $this->assertArrayHasKey('id', $allProjects[0]);
    }

    /**
     *
     * @param $projectId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateProject')]
    public function testUpdateProject($projectId)
    {
        $projectNewName = self::$testName . '-Renamed';
        $projectUpdated = self::$Todoist->updateProject($projectId, ['name' => $projectNewName]);
        $this->assertArrayHasKey('name', $projectUpdated);
        $this->assertEquals($projectNewName, $projectUpdated['name']);
        $this->assertEquals($projectId, $projectUpdated['id']);
    }

    /**
     *
     * @param $projectId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \FabianBeiner\Todoist\TodoistException
     */
    #[Depends('testCreateProject')]
    public function testGetAllCollaborators($projectId)
    {
        $allCollaborators = self::$Todoist->getAllCollaborators($projectId);
        $this->assertIsArray($allCollaborators);
        foreach ($allCollaborators as $collaborator) {
            $this->assertArrayHasKey('id', $collaborator);
            $this->assertArrayHasKey('email', $collaborator);
        }
    }

    /**
     *
     * @param $projectId
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    #[Depends('testCreateProject')]
    public function testDeleteProject($projectId)
    {
        $success = self::$Todoist->deleteProject($projectId);
        $this->assertTrue($success);
    }
}
