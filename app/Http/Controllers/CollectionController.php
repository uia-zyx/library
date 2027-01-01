<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookPreviewResource;
use App\Models\Book;
use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CollectionController extends Controller
{
    function creatrCollection(Request $request)
    {
        
        $data = $request->validate(['namecollection' => 'required|string|max:255', 'booksarr' => 'required|json']);
        $ids = json_decode($data['booksarr'], true);
        if (!is_array($ids) || count($ids) > 500 || array_filter($ids, function ($id) { return !is_scalar($id) || !ctype_digit((string) $id); })) { return response()->json(['error' => 'Invalid book list'], 422); }
        Collection::create([
            'users_id' => Auth::user()->user_token_id,
            'namecollection' => $request->namecollection,
            'booksarr' => $request->booksarr,
        ]);
        return response()->json(null, 204);
    }
    function dellCollection($id)
    {
        Collection::where('users_id','=',Auth::user()->user_token_id)->where('id','=',$id)-> delete();
        return response()->json(null, 204);
    }
    function getCollection()
    {
        $array_push = [];
        $collections = Collection::where('users_id', '=', Auth::user()->user_token_id)->get();
        foreach ($collections as $item) {
            $books = Book::whereIn('id', json_decode($item->booksarr, true) ?: [])->get();
            $collect['namecollection']= $item->namecollection;
            $collect['id']= $item->id;
            $collect['books']= BookPreviewResource::collection($books)  ;
            array_push($array_push, $collect);
        }
        return response()->json(['data'=> $array_push], 200);
    }
}
