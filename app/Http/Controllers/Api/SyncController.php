<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SyncBooksJob;
use App\Models\SyncLog;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function store(Request $r)
    {
        $data = $r->validate([
            'q' => 'required|string|min:2|max:100'
        ]);

        SyncBooksJob::dispatch($data['q']);

        return response()->json([
            'message' => 'Sinkronisasi dijadwalkan'
        ], 202);
    }

    public function logs()
    {
        return SyncLog::latest('id')->paginate(15);
    }
}