<?php

namespace App\Jobs;

use App\Services\BookSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncBooksJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 60];

    public function __construct(public string $q = 'laravel')
    {
    }

    public function handle(BookSyncService $service): void
    {
        $service->run($this->q);
    }
}
