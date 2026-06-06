<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate the teacher authoring API to teachers (admins are allowed too, since the
 * underlying service guards already permit them). Students are rejected.
 */
class EnsureTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && ($user->isTeacher() || $user->isAdmin()), 403);

        return $next($request);
    }
}
