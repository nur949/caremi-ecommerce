<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pending, rejected or suspended vendors can sign in but only see their status page. */
class VendorApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $vendor = $request->user('vendor');
        if ($vendor && ! $vendor->isApproved()) {
            return redirect()->route('vendor.status');
        }

        return $next($request);
    }
}
