<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->has('lang')) {
            $lang = $request->input('lang');
            if (in_array($lang, ['en', 'fil'])) {
                session(['locale' => $lang]);

                $user = $request->user();

                if ($user !== null && $user->exists && $user->preferred_language !== $lang) {
                    $user->forceFill(['preferred_language' => $lang])->saveQuietly();
                }
            }
        }

        $user = $request->user();
        $preferredLocale = $user?->preferred_language;
        $locale = session('locale')
            ?? (in_array($preferredLocale, ['en', 'fil'], true) ? $preferredLocale : config('app.locale'));
        session(['locale' => $locale]);
        app()->setLocale($locale);

        return $next($request);
    }
}
