<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SessionController extends Controller
{
    public function store(LoginRequest $request): JsonResponse
    {
        // 理由（未登録・パスワード違い・停止中）は返さない。登録の有無を推測させないため。
        $attempted = Auth::attempt([
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'is_active' => true,
            fn (Builder $query) => $query->whereHas('organizations'),
        ]);

        if (! $attempted) {
            throw new AuthenticationException;
        }

        $request->session()->regenerate();

        return $this->profile(Auth::user(), Auth::user()->organizations()->orderBy('organizations.id')->firstOrFail());
    }

    public function show(Request $request): JsonResponse
    {
        return $this->profile($request->user(), $request->attributes->get(EnsureAdmin::ORGANIZATION));
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    private function profile(User $user, Organization $organization): JsonResponse
    {
        return response()->json(['data' => [
            'name' => $user->name,
            'email' => $user->email,
            'organization' => ['name' => $organization->name],
            'role' => $organization->pivot->role,
        ]]);
    }
}
