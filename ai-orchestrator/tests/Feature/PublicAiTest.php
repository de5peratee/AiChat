<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Llm\FakeProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PublicAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FakeProvider::reset();
    }

    public function test_lore_idea_generates_text_without_internal_token(): void
    {
        FakeProvider::$nextReply = 'Город спит под неоновым дождём. Под таверной гудит древний сервер.';

        $this->postJson('/api/v1/ai/lore-idea', [
            'title' => 'Неоновый Эдо',
            'genre' => 'cyberpunk',
            'tone' => 'dark',
        ])->assertOk()
            ->assertJsonPath('data.text', 'Город спит под неоновым дождём. Под таверной гудит древний сервер.');

        $this->assertDatabaseHas('ai_requests', ['purpose' => 'reply', 'status' => 'ok']);
    }

    public function test_lore_idea_validates_title(): void
    {
        $this->postJson('/api/v1/ai/lore-idea', ['genre' => 'fantasy'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['title']]);
    }
}
