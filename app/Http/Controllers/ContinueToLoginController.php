<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends a guest to the login page and brings them back to `to` afterwards
 * (the login form uses redirectIntended). Only same-site relative paths are accepted.
 */
class ContinueToLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $to = (string) $request->query('to', '/');

        if (! preg_match('#^/(?![/\\\\])#', $to)) {
            $to = '/';
        }

        if ($request->user()) {
            return redirect($to);
        }

        $request->session()->put('url.intended', url($to));

        return redirect()->route('login');
    }
}
