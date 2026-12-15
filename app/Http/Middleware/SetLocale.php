<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve application locale from session with Vietnamese default fallback.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = ['vi', 'en'];
        $sessionLocale = $request->session()->get('app_locale');
        $locale = in_array($sessionLocale, $supported, true)
            ? $sessionLocale
            : (in_array(config('app.locale'), $supported, true) ? config('app.locale') : 'vi');

        App::setLocale($locale);

        return $next($request);
    }
}
