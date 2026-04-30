<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_task(): void
    {
        $payload = [
            'title' => 'Buy milk',
            'description' => 'Two litres of whole milk',
            'status' => TaskStatus::Pending->value,
        ];

        $response = $this->postJson('/api/tasks', $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Buy milk')
            ->assertJsonPath('data.status', TaskStatus::Pending->value)
            ->assertJsonStructure([
                'data' => ['id', 'title', 'description', 'status', 'created_at', 'updated_at'],
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Buy milk',
            'status' => TaskStatus::Pending->value,
        ]);
    }

    public function test_create_task_requires_title(): void
    {
        $response = $this->postJson('/api/tasks', [
            'description' => 'No title here',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_create_task_rejects_invalid_status(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => 'Some task',
            'status' => 'archived',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_can_list_tasks(): void
    {
        Task::factory()->count(3)->create();

        $response = $this->getJson('/api/tasks');

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_returns_404_for_unknown_task(): void
    {
        $response = $this->getJson('/api/tasks/999');

        $response->assertNotFound();
    }

    public function test_can_update_task(): void
    {
        $task = Task::factory()->create([
            'title' => 'Old title',
            'status' => TaskStatus::Pending,
        ]);

        $response = $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'New title',
            'status' => TaskStatus::Done->value,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.title', 'New title')
            ->assertJsonPath('data.status', TaskStatus::Done->value);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'New title',
            'status' => TaskStatus::Done->value,
        ]);
    }

    public function test_can_delete_task(): void
    {
        $task = Task::factory()->create();

        $response = $this->deleteJson("/api/tasks/{$task->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }
}
