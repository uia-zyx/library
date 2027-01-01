<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BookPreviewResource;

class ActionController extends Controller
{
    function createaction(Request $request)
    {
        abort_unless(Auth::user()->user->role === 'admin', 403);
        $valide = Validator::make($request->all(), [
            'title_action' => 'required|string|max:255',
            'description_action' => 'required|string|max:50000',
            'books_action' => 'required|json',
            'img_action' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:4096',
        ]);
        if ($valide->fails()) {
            return response()->json(['error' => $valide->errors()], 422);
        }
        $ids = json_decode($request->books_action, true);
        if (!is_array($ids) || count($ids) > 100 || array_filter($ids, function ($id) { return !is_scalar($id) || !ctype_digit((string) $id); })) { return response()->json(['error' => 'Invalid book list'], 422); }
        $img_action = $request->hasFile('img_action') ? $request->file('img_action')->store('public/images') : '';
        Action::create([
            'title_action' => $request->title_action,
            'description_action' => $request->description_action,
            'books_action' => $request->books_action,
            'img_action' =>   $img_action,
        ]);
        return response()->json(null, 204);
    }
    function geteaction(Request $request)
    {
        $array_push = [];

        $actions = Action::inRandomOrder()->limit(10)->get();
        foreach ($actions as $item) {
            $books = Book::whereIn('id', json_decode($item->books_action, true) ?: [])->get();
            $action =  $item;
            $action['books'] = BookPreviewResource::collection($books);
            array_push($array_push, $action);
        }
        return response()->json(['data' => $array_push], 200);
    }
    function getActionId($id)
    {
        $action = Action::firstWhere('id', $id);
        if (!$action) { return response()->json(['error' => 'Collection not found'], 404); }
        $books = Book::whereIn('id', json_decode($action->books_action, true) ?: [])->get();
        $action['books'] = BookPreviewResource::collection($books);
        return response()->json(['data' => $action], 200);
    }
}
