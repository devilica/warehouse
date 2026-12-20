<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\DemoAuthToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDemoToken
{
    public function __construct(private DemoAuthToken $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $this->tokens->userIdFrom($request->bearerToken());

        if ($userId !== null) {
            $user = User::query()->find($userId);

            if ($user) {
                Auth::guard('web')->setUser($user);
                $request->setUserResolver(fn () => $user);
            }
        }

        return $next($request);
    }
}
