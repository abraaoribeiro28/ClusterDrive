<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Symfony\Component\HttpFoundation\Response;

class RequireSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isLivewireUpdate($request)) {
            return $next($request);
        }

        $pending = ! User::exists();

        if ($pending && ! $request->routeIs('setup')) {
            return redirect()->route('setup');
        }

        if (! $pending && $request->routeIs('setup')) {
            return redirect()->route('login');
        }

        return $next($request);
    }

    private function isLivewireUpdate(Request $request): bool
    {
        return trim($request->path(), '/') === trim(app(HandleRequests::class)->getUpdateUri(), '/');
    }
}
