<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\Token;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Laravel's stock TokenGuard reads query/body api_token before the
        // Authorization header. That confuses the caller with the *target*
        // session of logout. Authenticate only the bearer in the header.
        Auth::viaRequest('library-bearer', function (Request $request) {
            $authorization = $request->headers->get('Authorization', '');
            if (!is_string($authorization) || !preg_match('/\ABearer ([A-Za-z0-9]{64})\z/i', $authorization, $matches)) {
                return null;
            }
            $bearer = $matches[1];
            $session = Token::where('api_token', $bearer)->where('del', false)->first();
            // MySQL/MariaDB's default text collation is case-insensitive;
            // tokens must not inherit that behavior.
            if (!$session || !hash_equals((string) $session->api_token, $bearer) || !$session->user || !$session->user->verification) {
                return null;
            }
            return $session;
        });
    }
}
