<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class LogoutIfInactive
{
    /**
     * Timeout in seconds.
     * Change this value to adjust inactivity timeout.
     *
     * @var int
     */
    protected int $timeout = 600;

    /**
     * Handle an incoming request.
     *
     * If the user is authenticated, check the session's `last_activity` timestamp.
     * If the difference is greater than the timeout, log the user out and invalidate the session.
     * Otherwise, update `last_activity` to the current timestamp.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $now = Carbon::now()->getTimestamp();

        // 1) If session-based (web) auth is present, use session last_activity
        if (Auth::check() && $request->hasSession()) {
            $session = $request->session();
            $last = $session->get('last_activity');

            if ($last && ($now - $last) > $this->timeout) {
                // Logout and invalidate session
                Auth::logout();
                $session->invalidate();
                $session->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Logged out due to inactivity.'], 401);
                }

                return redirect('/login')->with('message', 'Logged out due to inactivity.');
            }

            // Update last activity timestamp
            $session->put('last_activity', $now);
        }

        // 2) If a JWT bearer token is present (API), track inactivity per token in cache
        try {
            $token = JWTAuth::getToken();
        } catch (JWTException $e) {
            $token = null;
        }

        if ($token) {
            // Use a stable cache key; avoid storing raw tokens
            $key = 'jwt_last_activity:' . sha1((string) $token);
            $last = Cache::get($key);

            if ($last && ($now - $last) > $this->timeout) {
                // Invalidate the JWT token so further requests fail
                try {
                    JWTAuth::invalidate($token);
                } catch (\Exception $e) {
                    // ignore failures during invalidation
                }

                Cache::forget($key);

                return response()->json(['message' => 'Logged out due to inactivity.'], 401);
            }

            // Update last activity in cache. Keep a TTL slightly longer than timeout.
            Cache::put($key, $now, $this->timeout + 60);
        }

        return $next($request);
    }
}
