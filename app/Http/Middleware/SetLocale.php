<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Shows the screens in the language the person last picked (English or Nepali). */
class SetLocale
{
    public const LOCALES = ['en' => 'English', 'ne' => 'नेपाली'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;
        if (array_key_exists((string) $locale, self::LOCALES)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
