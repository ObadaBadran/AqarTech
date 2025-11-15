<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
           // dd("entered");
           

         if (auth()->check() && auth()->user()->role === 'customer') {
            return $next($request);
        }

        return response()->json([
            'status' => false,
            'message' => 'Unauthorized customer only'
        ],403);
        
    }
}
