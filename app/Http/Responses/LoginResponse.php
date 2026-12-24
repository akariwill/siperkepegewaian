<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $routeName = $request->user()?->dashboardRouteName();

        abort_if($routeName === null, 403, 'Role akun tidak dikenali.');

        if ($request->wantsJson()) {
            return response()->json([
                'two_factor' => false,
                'redirect' => route($routeName),
            ]);
        }

        return redirect()->route($routeName);
    }
}
