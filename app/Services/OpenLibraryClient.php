<?php
namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OpenLibraryClient
{
    public function search(string $q, int $limit = 20): array
    {
        $response = Http::baseUrl(config('services.openlibrary.url'))
            ->withUserAgent('BooksSync/1.0 ('.config('services.openlibrary.contact').')')
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(30)
            // backoff eksponensial: tunggu 1s, 2s, 4s
            ->retry(
                [1000, 2000, 4000],
                when: function ($e) {

                // Mengulang jika terjadi timeout atau koneksi gagal
                if ($e instanceof ConnectionException) {
                    return true;
                }

                // Mengulang jika server memberikan HTTP 429 atau 5xx tertentu
                return $e instanceof RequestException
                    && in_array(
                        $e->response->status(),
                        [429, 500, 502, 503]
                    );
                },
            throw: false
            )
            ->get('/search.json', [
                'q' => $q,
                'limit' => $limit,
                'fields' => 'key,title,author_name,first_publish_year',
            ]);

        $response->throw();   // lempar exception jika tetap gagal setelah retry

        return $response->json('docs', []);
    }
}