<?php

namespace App\Http\Middleware;

use App\Services\DemoDateRoller;
use App\Services\DemoSqliteBootstrap;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoDatabase
{
    public function __construct(
        private DemoSqliteBootstrap $bootstrap,
        private DemoDateRoller $roller,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('testing')) {
            $this->bootstrap->ensure();
            $this->roller->rollIfNeeded();
        }

        return $next($request);
    }
}
