<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\RoleWorkspaceRedirector;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Symfony\Component\HttpFoundation\Response;

class RoleBasedLoginResponse implements LoginResponse
{
    public function __construct(private readonly RoleWorkspaceRedirector $redirector) {}

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        /** @var User $user */
        $user = $request->user();

        return redirect()->to($this->redirector->pathFor($user));
    }
}
