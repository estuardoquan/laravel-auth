<?php

namespace EQ\Laravel\Auth\Http\Controllers\OAuth;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController as PassportApproveAuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

class ApproveAuthorizationController extends PassportApproveAuthorizationController
{
    /**
     * Approve the authorization request.
     */
    public function approve(Request $request, ResponseInterface $psrResponse): Response
    {
        $response = parent::approve($request, $psrResponse);

        if (! $request->inertia() || ! $response->headers->has('Location')) {
            return $response;
        }

        return Inertia::location($response->headers->get('Location'));
    }
}
