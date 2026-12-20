<?php
namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_flow(): void
    {
        $id = $this->postJson('/api/books', ['title' => 'Tes', 'first_publish_year' => 2020])
            ->assertStatus(201)->json('id');

        $this->getJson('/api/books')->assertOk();
        $this->getJson("/api/books/$id")->assertOk()->assertJsonPath('title', 'Tes');

        $this->putJson("/api/books/$id", ['title' => 'Baru'])
            ->assertOk()->assertJsonPath('title', 'Baru');

        $this->deleteJson("/api/books/$id")->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $id]);
    }

    public function test_store_requires_title(): void
    {
        $this->postJson('/api/books', [])->assertStatus(422)->assertJsonValidationErrors('title');
    }
}