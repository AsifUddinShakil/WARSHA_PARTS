<?php

namespace App\Http\Controllers\Panel;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LanguageController extends PanelController
{
    public function update(Request $request): RedirectResponse
    {
        $locale = $request->validate([
            'locale' => ['required', 'in:ar,en'],
        ])['locale'];

        $request->session()->put('panel_locale', $locale);
        Cookie::queue('panel_locale', $locale, 60 * 24 * 365);

        return back();
    }
}
