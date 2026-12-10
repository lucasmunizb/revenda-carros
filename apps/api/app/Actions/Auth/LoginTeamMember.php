<?php

namespace App\Actions\Auth;

use App\Models\Tenant;
use App\Models\UserIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** Descobre a matriz pelo e-mail e autentica no schema dela. */
final class LoginTeamMember
{
    public function handle(string $email, string $password): bool
    {
        $id = UserIndex::find($email)?->tenant_id;
        $tenant = $id === null ? null : Tenant::find($id);

        if ($tenant === null) {
            Hash::make($password);   // mesmo custo de bcrypt: o tempo não revela quem tem conta

            return false;
        }

        tenancy()->initialize($tenant);

        return Auth::guard('web')->attempt(['email' => $email, 'password' => $password]);
    }
}
