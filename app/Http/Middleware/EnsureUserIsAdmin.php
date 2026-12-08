<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só o administrador passa. Fica depois do `auth`, que já mandou o visitante
 * para o login; aqui o bibliotecário comum recebe 403.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403, 'Only an administrator can do this.');

        return $next($request);
    }
}
