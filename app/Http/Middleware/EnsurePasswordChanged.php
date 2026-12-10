<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un client qui se connecte avec un mot de passe provisoire (donné en boutique)
 * doit d'abord en choisir un nouveau : toutes les pages de l'espace client
 * redirigent vers le formulaire de changement tant que ce n'est pas fait.
 */
class EnsurePasswordChanged
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $mustChange = (bool) $request->user()?->must_change_password;

        if ($mustChange && ! $request->routeIs('client.password.*')) {
            return redirect()->route('client.password.edit');
        }

        return $next($request);
    }
}
