<?php

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * APIエラーの共通形式: { "error": { "code", "message", "details" } }
 * details は入力エラーのときだけ項目別メッセージを持つ。内部例外やSQLの内容は返さない。
 */
final class ApiErrorRenderer
{
    private const ERRORS = [
        400 => ['bad_request', 'リクエストが正しくありません。'],
        401 => ['unauthenticated', '認証が必要です。'],
        403 => ['forbidden', 'この操作は許可されていません。'],
        404 => ['not_found', '見つかりませんでした。'],
        405 => ['method_not_allowed', 'このHTTPメソッドは使用できません。'],
        409 => ['conflict', '現在の状態と競合しています。'],
        419 => ['session_expired', 'セッションの有効期限が切れました。'],
        422 => ['validation_error', '入力内容を確認してください。'],
        429 => ['too_many_requests', 'リクエストが多すぎます。しばらくしてからお試しください。'],
        503 => ['service_unavailable', '現在サービスを利用できません。'],
    ];

    public static function render(Throwable $e): JsonResponse
    {
        $status = match (true) {
            $e instanceof ValidationException => 422,
            $e instanceof AuthenticationException => 401,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            default => 500,
        };

        [$code, $message] = self::ERRORS[$status] ?? ($status < 500
            ? ['request_error', 'リクエストを処理できませんでした。']
            : ['server_error', 'サーバーでエラーが発生しました。']);

        return new JsonResponse(
            ['error' => [
                'code' => $code,
                'message' => $message,
                'details' => $e instanceof ValidationException ? $e->errors() : null,
            ]],
            $status,
            $e instanceof HttpExceptionInterface ? $e->getHeaders() : [],
            JSON_UNESCAPED_UNICODE,
        );
    }
}
