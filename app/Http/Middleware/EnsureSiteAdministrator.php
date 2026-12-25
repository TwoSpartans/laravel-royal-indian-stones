<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSiteAdministrator
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && $user->deactivated_at !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors([
                'email' => 'Those details do not match our records.',
            ]);
        }

        if (! $user instanceof User || ! $user->is_site_admin) {
            if ($user instanceof User && $user->portal_role !== null) {
                return redirect()->route('portal.home');
            }

            abort(403);
        }

        return $next($request);
    }
}
