<?php
namespace App\Services;

use App\Models\{Book, SyncLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class BookSyncService
{
    public function __construct(private OpenLibraryClient $api) {}

    public function run(string $q): SyncLog
    {
        $log = SyncLog::create(['started_at' => now()]);

        try {
            $docs = $this->api->search($q);
            $fetchedAt = now();           // dipakai sebagai synced_at data eksternal
            $inserted = $updated = 0;

            DB::transaction(function () use ($docs, $fetchedAt, &$inserted, &$updated) {
                foreach ($docs as $d) {
                    if (empty($d['key']) || empty($d['title'])) continue;

                    $data = [
                        'title' => Str::limit($d['title'], 255, ''),
                        'author_name' => isset($d['author_name'])
                            ? Str::limit(implode(', ', $d['author_name']), 255, '') : null,
                        'first_publish_year' => $d['first_publish_year'] ?? null,
                    ];

                    $book = Book::where('external_id', $d['key'])->first();

                    if (!$book) {
                        Book::create($data + ['external_id' => $d['key'], 'synced_at' => $fetchedAt]);
                        $inserted++;
                    } elseif (is_null($book->synced_at) || $fetchedAt->gte($book->synced_at)) {
                        // last-write-wins: data yang lebih baru menang
                        $book->update($data + ['synced_at' => $fetchedAt]);
                        $updated++;
                    }
                    // jika synced_at lokal lebih baru, data lokal dipertahankan
                }
            });

            $log->update([
                'finished_at' => now(),
                'total_fetched' => count($docs),
                'total_inserted' => $inserted,
                'total_updated' => $updated,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'finished_at' => now(),
                'error_message' => Str::limit($e->getMessage(), 1000),
            ]);
            throw $e;
        }

        return $log;
    }
}