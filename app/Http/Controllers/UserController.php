<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Intervention\Image\Facades\Image;
class UserController extends Controller
{
    function updateprofile(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'sometimes|required|string|max:100', 'last_name' => 'sometimes|required|string|max:100',
            'patronymic' => 'sometimes|required|string|max:100', 'about_title' => 'nullable|string|max:255',
            'about_information' => 'nullable|string|max:50000',
            'avatar' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:4096',
            'about_img' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:4096',
        ]);
        unset($data['avatar'], $data['about_img']);
        foreach (['avatar', 'about_img'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('public/images');
            }
        }
        // Email is the passwordless authentication identifier. Do not change
        // it, or a non-existent password column, via profile editing.
        if ($data) { DB::table('users')->where('id', Auth::user()->user_token_id)->update($data); }
        return response()->json(null, 204);
    }
    function getprofile()
    {
        $user = DB::table('users')->where('id', '=',  Auth::user()->user_token_id)->first();
        return response()->json([
            'data' => [
                'id' => $user->id,
                'first_name' => ucfirst($user->first_name),
                'last_name' => ucfirst($user->last_name),
                'patronymic' => ucfirst($user->patronymic),
                'email' => $user->email,
                'avatar' => $user->avatar,
                'about_img' => $user->about_img,
                'about_title' => $user->about_title,
                'about_information' => $user->about_information,
            ]
        ], 200);
    }
    function getUser($id)
    {
        $user = DB::table('users')->find($id);
        if (!$user) { return response()->json(['error' => 'User not found'], 404); }

        return response()->json([
            'data' => [
                'first_name' =>  ucfirst($user->first_name),
                'last_name' =>  ucfirst($user->last_name),
                'avatar' => $user->avatar,
                'about_img' => $user->about_img,
                'about_information' => $user->about_information,
                'sum_likes' => DB::table('like_comments')->where('like_user_id', '=', $id)->count(),
                'sum_comments' => DB::table('comments')->where('user_comment_id', '=', $id)->count(),
                'sum_watchbooks' => [
                    'allWatch' => DB::table('watchbooks')->where('watch_user_id', '=', $id)->count(),
                    'uniqueWatch' => DB::table('watchbooks')->where('watch_user_id', '=', $id)->distinct()->count('watch_book_id'),
                ],
            ]
        ], 200);
    }
}
