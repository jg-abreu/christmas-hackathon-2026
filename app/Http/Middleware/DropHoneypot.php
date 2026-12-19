<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forms carry a field people never see (hidden with CSS, skipped by screen
 * readers and the keyboard). Bots that fill every field fill it too. Those
 * posts are dropped without saying why, so the bot gets no hint.
 */
class DropHoneypot
{
    public const FIELD = 'website';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && filled($request->input(self::FIELD))) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
