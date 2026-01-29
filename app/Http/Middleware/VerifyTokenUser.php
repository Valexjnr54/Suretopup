<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class VerifyTokenUser
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            // Get the authenticated user
            $user = JWTAuth::parseToken()->authenticate();
            
            // If no user is found, return unauthorized
            if (!$user) {
                return response()->json([
                    'status' => 401,
                    'response' => 'Unauthorized',
                    'message' => 'User not found'
                ], 401);
            }
            
            // You can add additional user checks here if needed
            // For example: if ($user->role !== 'user') { ... }
            
        } catch (TokenExpiredException $e) {
            return response()->json([
                'status' => 401,
                'response' => 'Unauthorized',
                'message' => 'Token has expired'
            ], 401);
        } catch (TokenInvalidException $e) {
            return response()->json([
                'status' => 401,
                'response' => 'Unauthorized',
                'message' => 'Token is invalid'
            ], 401);
        } catch (JWTException $e) {
            return response()->json([
                'status' => 401,
                'response' => 'Unauthorized',
                'message' => 'Token not provided'
            ], 401);
        }

        return $next($request);
    }
}