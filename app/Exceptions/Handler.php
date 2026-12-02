<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->renderable(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 503 && !$request->expectsJson()) {
                $reason = $e->getMessage() ?: __('Scheduled system maintenance or temporary service interruption.');
                return response()->view('errors.503', [
                    'exception' => $e,
                    'reason' => $reason,
                ], 503);
            }
        });

        $this->renderable(function (PDOException $e, Request $request) {
            if ($this->isDatabaseConnectionError($e)) {
                $reason = __('The database service is currently offline or unreachable. Please wait a moment or ask your administrator to start the database server.');
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'status' => 'error',
                        'message' => $reason,
                    ], 503);
                }
                return response()->view('errors.503', [
                    'reason' => $reason,
                ], 503);
            }
        });

        $this->renderable(function (QueryException $e, Request $request) {
            if ($this->isDatabaseConnectionError($e)) {
                $reason = __('The database service is currently offline or unreachable. Please wait a moment or ask your administrator to start the database server.');
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'status' => 'error',
                        'message' => $reason,
                    ], 503);
                }
                return response()->view('errors.503', [
                    'reason' => $reason,
                ], 503);
            }
        });
    }

    protected function isDatabaseConnectionError(\Throwable $e): bool
    {
        $msg = $e->getMessage();
        return str_contains($msg, 'SQLSTATE[HY000] [2002]')
            || str_contains($msg, 'SQLSTATE[HY000] [2003]')
            || str_contains($msg, 'SQLSTATE[HY000] [2006]')
            || str_contains($msg, 'SQLSTATE[HY000] [1045]')
            || str_contains($msg, 'SQLSTATE[HY000] [1049]')
            || str_contains($msg, 'No connection could be made');
    }
}
