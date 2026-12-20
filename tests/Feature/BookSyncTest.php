<?php
namespace Tests\Feature;

use App\Jobs\SyncBooksJob;
use App\Models\Book;
use App\Models\SyncLog;
use App\Services\BookSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class BookSyncTest extends TestCase
{
    use RefreshDatabase;

    private function docs(): array
    {
        return ['docs' => [
            ['key' => '/works/OL1W', 'title' => 'Laravel Up & Running',
             'author_name' => ['Matt Stauffer'], 'first_publish_year' => 2016],
            ['key' => '/works/OL2W', 'title' => 'Laravel Testing',
             'author_name' => ['A', 'B'], 'first_publish_year' => 2020],
        ]];
    }

    public function test_sync_inserts_new_books_and_writes_log(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response($this->docs(), 200)]);

        $log = app(BookSyncService::class)->run('laravel');

        $this->assertDatabaseCount('books', 2);
        $this->assertSame(2, $log->total_fetched);
        $this->assertSame(2, $log->total_inserted);
        $this->assertSame(0, $log->total_updated);
        $this->assertNull($log->error_message);
    }

    public function test_second_sync_updates_without_duplicates(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response($this->docs(), 200)]);

        app(BookSyncService::class)->run('laravel');
        $log = app(BookSyncService::class)->run('laravel');

        $this->assertDatabaseCount('books', 2);
        $this->assertSame(0, $log->total_inserted);
        $this->assertSame(2, $log->total_updated);
    }

    public function test_newer_local_data_is_not_overwritten(): void
    {
        Book::create([
            'external_id' => '/works/OL1W', 'title' => 'Judul Lokal',
            'synced_at' => now()->addHour(),
        ]);
        Http::fake(['openlibrary.org/*' => Http::response($this->docs(), 200)]);

        app(BookSyncService::class)->run('laravel');

        $this->assertSame('Judul Lokal', Book::where('external_id', '/works/OL1W')->value('title'));
    }

    public function test_older_local_data_is_overwritten(): void
    {
        Book::create([
            'external_id' => '/works/OL1W', 'title' => 'Judul Lama',
            'synced_at' => now()->subDay(),
        ]);
        Http::fake(['openlibrary.org/*' => Http::response($this->docs(), 200)]);

        app(BookSyncService::class)->run('laravel');

        $this->assertSame('Laravel Up & Running', Book::where('external_id', '/works/OL1W')->value('title'));
    }

    public function test_retries_after_http_429_then_succeeds(): void
    {
        Sleep::fake();
        Http::fake(['openlibrary.org/*' => Http::sequence()
            ->push([], 429)
            ->push($this->docs(), 200)]);

        $log = app(BookSyncService::class)->run('laravel');

        $this->assertSame(2, $log->total_inserted);
        Http::assertSentCount(2);
    }

    public function test_failure_is_recorded_in_sync_logs(): void
    {
        Sleep::fake();
        Http::fake(['openlibrary.org/*' => Http::response([], 500)]);

        try {
            app(BookSyncService::class)->run('laravel');
            $this->fail('Exception diharapkan');
        } catch (\Throwable $e) {
            // diharapkan
        }

        $log = SyncLog::first();
        $this->assertNotNull($log->error_message);
        $this->assertNotNull($log->finished_at);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_sync_endpoint_dispatches_job_and_validates_input(): void
    {
        Queue::fake();

        $this->postJson('/api/sync', ['q' => 'laravel'])->assertStatus(202);
        Queue::assertPushed(SyncBooksJob::class);

        $this->postJson('/api/sync', [])->assertStatus(422);
    }
}