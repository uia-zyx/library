<?php

namespace App\Http\Controllers;

use App\Models\Token;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), ['email' => 'required|string|max:100|email']);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $user = User::where('email', strtolower($request->email))->first();
        if (!$user || !$user->verification) {
            return response()->json(['error' => ['code' => 401, 'message' => 'Unauthorized', 'email' => ['Учётная запись не подтверждена']]], 401);
        }
        $this->sendLink($user, false);
        return response()->noContent();
    }

    public function reg(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100', 'last_name' => 'required|string|max:100',
            'patronymic' => 'required|string|max:100', 'email' => 'required|string|max:100|email',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $data = $validator->validated();
        $data['email'] = strtolower($data['email']);
        $user = User::firstWhere('email', $data['email']);
        if ($user && $user->verification) {
            return response()->json(['error' => ['email' => ['Email уже зарегистрирован']]], 422);
        }
        // Never accept role, verification, key, avatar or identifiers from the caller.
        if ($user) {
            $user->fill($data)->save();
        } else {
            $user = User::create($data);
        }
        $this->sendLink($user, true);
        return response()->noContent();
    }

    private function sendLink(User $user, bool $registration): void
    {
        $key = Str::random(64);
        $user->verificationkey = hash('sha256', $key);
        $user->verification_expires_at = now()->addMinutes(20);
        $user->save();
        $url = rtrim(config('app.url'), '/').'/api/sdfvsdfdsvfdscfdsvfsdvfdvfvdsfsds/'.$key;
        Mail::send('authreg', ['user' => $user, 'url' => $url, 'registration' => $registration], function ($message) use ($user, $registration) {
            $message->to($user->email, $user->first_name)->subject($registration ? 'Подтвердите Email' : 'Ваш ключ авторизации');
        });
    }

    public function authCheck()
    {
        return response()->json(['data' => Auth::check()]);
    }

    public function authAdminCheck()
    {
        if (Auth::user()->user->role !== 'admin') {
            return response()->json(['error' => ['code' => 401, 'message' => 'not admin']], 401);
        }
        return response()->json(['data' => true]);
    }

    public function logout(Request $request)
    {
        $auth = Auth::user();
        // A logout target belongs in the POST body, not in URL credentials.
        if ($request->query->has('api_token')) {
            return response()->json(['error' => 'Session target must be supplied in the request body'], 422);
        }
        $target = $request->input('api_token', $auth->api_token);
        if (!is_string($target) || !preg_match('/\A[A-Za-z0-9]{64}\z/', $target)) {
            return response()->json(['error' => 'Invalid session target'], 422);
        }
        // The UI can revoke another of the same user's sessions, never another user's.
        $session = Token::where('user_token_id', $auth->user_token_id)->where('api_token', $target)->where('del', false)->first();
        if ($session && hash_equals((string) $session->api_token, $target)) {
            $session->update(['api_token' => null, 'del' => true]);
        }
        return response()->noContent();
    }

    public function getTokens()
    {
        return response()->json(['data' => Token::where('user_token_id', Auth::user()->user_token_id)
            ->where('del', false)->get()->makeHidden('user')]);
    }

    public function tokenUpdate(Request $request)
    {
        if ($request->query->has('api_token')) {
            return response()->json(['error' => 'Session target must be supplied in the request body'], 422);
        }
        $data = $request->validate(['api_token' => 'required|string|size:64', 'browser' => 'required|string|max:255']);
        $session = Auth::user();
        if (!hash_equals((string) $session->api_token, $data['api_token'])) {
            return response()->json(['error' => 'Session mismatch'], 403);
        }
        $session->update(['browser' => $data['browser']]);
        return response()->noContent();
    }

    public function verification(Request $request, $key)
    {
        if (!is_string($key) || strlen($key) !== 64) {
            return redirect('/');
        }
        $token = DB::transaction(function () use ($request, $key) {
            $user = User::where('verificationkey', hash('sha256', $key))
                ->where('verification_expires_at', '>', now())->lockForUpdate()->first();
            if (!$user) {
                return null;
            }
            $user->verification = true;
            $user->verificationkey = null;
            $user->verification_expires_at = null;
            $configuredAdmin = trim((string) config('library.admin_email'));
            if ($configuredAdmin !== '' && strcasecmp($configuredAdmin, $user->email) === 0) {
                $user->role = 'admin';
            }
            $user->save();
            $token = Str::random(64);
            // No third-party IP lookup: prevents exposing the caller's address or credentials.
            Token::create([
                'user_token_id' => $user->id, 'api_token' => $token,
                'browser' => '', 'ip' => $request->ip(),
                'type' => filter_var($request->ip(), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? 'IPv6' : 'IPv4',
                'del' => false,
            ]);
            return $token;
        });
        if (!$token) {
            return redirect('/');
        }
        return redirect('/authgenreratetoken/'.$token)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
