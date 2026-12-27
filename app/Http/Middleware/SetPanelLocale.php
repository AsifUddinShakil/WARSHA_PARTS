<?php

namespace App\Http\Middleware;

use App\Support\UiTranslator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetPanelLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*')) {
            return $next($request);
        }

        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        if (
            $locale === 'ar'
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
        ) {
            $content = $response->getContent();

            if (is_string($content)) {
                $response->setContent(UiTranslator::translateHtml($content));
            }
        }

        return $response;
    }

    private function resolveLocale(Request $request): string
    {
        foreach ([$request->query('lang'), $request->session()->get('panel_locale'), $request->cookie('panel_locale')] as $candidate) {
            if ($candidate === 'ar' || $candidate === 'en') {
                return $candidate;
            }
        }

        return config('app.locale', 'en');
    }
}
