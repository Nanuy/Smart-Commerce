<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Selling pages need an approved store. Otherwise send the user to onboarding / status. */
class EnsureSeller
{
    public function handle(Request $request, Closure $next)
    {
        $store = $request->user()?->store;

        if (! $store) {
            return redirect()->route('seller.onboarding');
        }
        if ($store->status !== 'approved') {
            return redirect()->route('seller.status');
        }

        return $next($request);
    }
}
