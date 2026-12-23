<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Until the business has been set up, every page leads to the setup wizard; afterwards the wizard is closed. */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $installed = Business::query()->exists();
        $onSetup = $request->routeIs('setup.*');

        if (! $installed && ! $onSetup) {
            return redirect()->route('setup.show');
        }
        if ($installed && $onSetup) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
