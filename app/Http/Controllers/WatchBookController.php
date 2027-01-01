<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WatchBookController extends Controller
{
    function addwatchBook($id)
    {
        if (!DB::table('books')->where('id', $id)->exists()) { return response()->json(['error' => 'Book not found'], 404); }
        DB::table('watchbooks')->insert([
            'watch_user_id' => Auth::user()->user_token_id,
            'watch_book_id' => $id,
        ]);
        return response()->json(null, 204);
    }
}
