<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    // Menampilkan semua buku
    public function index()
    {
        return Book::latest()->paginate(15);
    }

    // Menampilkan satu buku
    public function show(Book $book)
    {
        return $book;
    }

    // Menambahkan buku
    public function store(Request $r)
    {
        $data = $r->validate([
            'title' => 'required|string|max:255',
            'author_name' => 'nullable|string|max:255',
            'first_publish_year' => 'nullable|integer|between:1000,2100',
        ]);

        $data['synced_at'] = now();

        return response()->json(Book::create($data), 201);
    }

    // Mengedit buku
    public function update(Request $r, Book $book)
    {
        $data = $r->validate([
            'title' => 'sometimes|required|string|max:255',
            'author_name' => 'nullable|string|max:255',
            'first_publish_year' => 'nullable|integer|between:1000,2100',
        ]);

        $data['synced_at'] = now();

        $book->update($data);

        return $book;
    }

    // Menghapus buku
    public function destroy(Book $book)
    {
        $book->delete();

        return response()->noContent();
    }
}
