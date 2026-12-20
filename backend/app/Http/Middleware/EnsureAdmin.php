<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 有効なアカウントで、組織に所属している人だけを通す。
 * ログイン後に停止・脱退した場合もすぐ止まるよう、リクエストのたびにDBの値で判定する。
 */
class EnsureAdmin
{
    /** 操作対象の組織。クライアントが送る組織IDは使わず、所属から決める。 */
    public const ORGANIZATION = 'admin_organization';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $organization = $user instanceof User && $user->is_active
            ? $user->organizations()->orderBy('organizations.id')->first()
            : null;

        if ($organization === null) {
            throw new AuthenticationException;
        }

        $request->attributes->set(self::ORGANIZATION, $organization);

        return $next($request);
    }
}
