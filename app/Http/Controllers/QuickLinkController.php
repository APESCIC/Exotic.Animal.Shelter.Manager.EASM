<?php

namespace App\Http\Controllers;

use App\Support\QuickLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuickLinkController extends Controller
{
    public function edit(Request $request, QuickLinks $quickLinks): View
    {
        $user = $request->user();

        return view('quick-links.edit', [
            'links' => $quickLinks->forUser($user),
            'allowed' => array_values($quickLinks->allowedMap($user)),
            'selected' => is_array($user->quick_links) ? $user->quick_links : QuickLinks::DEFAULTS,
        ]);
    }

    public function update(Request $request, QuickLinks $quickLinks): RedirectResponse
    {
        $user = $request->user();
        $routes = $request->input('routes', []);
        if (! is_array($routes)) {
            $routes = [];
        }

        $user->quick_links = $quickLinks->sanitize($user, $routes);
        $user->save();

        return redirect()
            ->route('quick-links.edit')
            ->with('status', 'Your quick links were saved.');
    }
}
