<?php

namespace EQ\Laravel\Auth\Http\Controllers\OAuth;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController as PassportDenyAuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

class DenyAuthorizationController extends PassportDenyAuthorizationController
{
    /**
     * Deny the authorization request.
     */
    public function deny(Request $request, ResponseInterface $psrResponse): Response
    {
        $response = parent::deny($request, $psrResponse);

        if (! $request->inertia() || ! $response->headers->has('Location')) {
            return $response;
        }

        return Inertia::location($response->headers->get('Location'));
    }
}
