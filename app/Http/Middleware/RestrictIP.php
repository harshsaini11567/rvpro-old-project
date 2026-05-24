<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RestrictIP
{
 
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Skip if not logged in
        if (!$user) {
            return $next($request);
        }

        // dd($user);
        // Super Admin bypass
        if ($user->is_super_admin) {
            return $next($request);
        }

        $allowedIps = getSetting('allowed_ips');

        //  Fix JSON → array
        if (is_string($allowedIps)) {
            $allowedIps = json_decode($allowedIps, true);
        }

        $allowedIps = $allowedIps ?? [];

        // Check IP
        if (!in_array($request->ip(), $allowedIps, true)) {

            Auth::logout();

            return redirect()
                ->route('login')
                ->with('error', 'Your IP is not allowed.');
        }

        return $next($request);
    }

    // private function isApiRequest(Request $request)
    // {
    //     return strpos($request->path(), 'api/') === 0
    //         || $request->is('api/*')
    //         || $request->header('Accept') === 'application/json';
    // }
}
