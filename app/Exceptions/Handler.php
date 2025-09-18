<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function report(Throwable $e)
    {
        if (auth()->check()) {
            \App\Models\historyModel::log(auth()->id(), 'exception', get_class($e), null, null, [
                'message' => $e->getMessage()
            ]);
        }
        parent::report($e);
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        return response()->json([
            'status_code' => 401,
            'message' => 'Unauthorized - Please login first',
        ], 401);
    }

    public function render($request, Throwable $exception)
    {
        // Rate limiting
        if ($exception instanceof ThrottleRequestsException) {
            return response()->json([
                'status'  => 429,
                'message' => 'Too many requests. Please slow down.',
                'retry_after' => $exception->getHeaders()['Retry-After'] ?? 60
            ], 429);
        }

        // Method not allowed
        if ($exception instanceof MethodNotAllowedHttpException) {
            $allowedMethods = $exception->getHeaders()['Allow'] ?? 'Unknown';
            return response()->json([
                'status' => 405,
                'message' => 'The ' . $request->method() . ' method is not supported. Supported methods: ' . $allowedMethods,
                'error' => 'Method Not Allowed'
            ], 405);
        }

        // Not found
        if ($exception instanceof NotFoundHttpException) {
            return response()->json([
                'status' => 404,
                'message' => 'The requested resource was not found.',
                'error' => 'Not Found'
            ], 404);
        }

        // Default: internal server error
        return response()->json([
            'status_code' => 500,
            'message' => 'Internal Server Error. Please try again later.',
            'error' => config('app.debug') ? $exception->getMessage() : 'Internal Server Error',
        ], 500);
    }
}
