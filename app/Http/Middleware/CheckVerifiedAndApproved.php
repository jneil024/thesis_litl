<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckVerifiedAndApproved
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        
        if (!$user) {
            return $next($request);
        }
        
        // Check if email is verified
        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }
        
        // Check if account is approved by admin
        if ($user->status !== 'approved') {
            auth()->logout();
            return redirect()->route('login')
                ->with('error', 'Your email is verified but account is pending admin approval. You will be notified when approved.');
        }
        
        return $next($request);
    }
}