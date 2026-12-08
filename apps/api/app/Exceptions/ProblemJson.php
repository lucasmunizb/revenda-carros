<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Erros de api/* no formato RFC 9457 (application/problem+json). */
class ProblemJson
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $e instanceof HttpResponseException) {
            return null;
        }

        $status = match (true) {
            $e instanceof ValidationException => 422,
            $e instanceof AuthenticationException => 401,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            default => 500,
        };
        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        $body = ['type' => 'about:blank', 'title' => Response::$statusTexts[$status] ?? 'Error', 'status' => $status];
        if ($e instanceof ValidationException) {
            $body['errors'] = $e->errors();
        } elseif ($status < 500 && $status !== 404 && $e->getMessage() !== '') {
            // 404 sem detail: a mensagem do ModelNotFound expõe nome de classe.
            $body['detail'] = $e->getMessage();
        }

        return response()->json($body, $status, ['Content-Type' => 'application/problem+json'] + $headers);
    }
}
