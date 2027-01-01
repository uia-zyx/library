<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function getIdfavourites(Request $request)
    {
        $data = $request->validate(['favouritesId' => 'nullable|json']);
        $ids = json_decode($data['favouritesId'] ?? '[]', true);
        if (!is_array($ids) || count($ids) > 500 || array_filter($ids, function ($id) { return !is_scalar($id) || !ctype_digit((string) $id); })) {
            return response()->json(['error' => 'Invalid book list'], 422);
        }
        $books = DB::table('books')->leftJoin('genres', 'books.genre_book_id', '=', 'genres.id')
            ->leftJoin('book_status', 'books.book_status_id', '=', 'book_status.id')
            ->whereIn('books.id', $ids)
            ->select('books.id', 'books.title', 'books.bookimg', 'books.reting', 'books.author', 'books.release', 'genres.genre', 'genres.genrename', 'book_status.status')
            ->orderByDesc('books.id')->get();
        return response()->json(['data' => $books]);
    }
}
