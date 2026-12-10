<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\LoginTeamMember;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\MeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login(LoginRequest $request, LoginTeamMember $login): Response
    {
        if (! $login->handle($request->string('email')->value(), $request->string('password')->value())) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        $request->session()->regenerate();
        $request->session()->put('tenant_id', tenant()->getTenantKey());

        return response()->noContent();
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request): MeResource
    {
        return new MeResource($request->user());
    }
}
