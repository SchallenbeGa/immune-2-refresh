<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // ✅ Handle TokenMismatch
        $this->renderable(function (\Exception $e) {
            if ($e->getPrevious() instanceof \Illuminate\Session\TokenMismatchException) {
                auth()->logout();

                return redirect()->route('login');
            }
        });

        // ✅ Handle 404 & 405 gracefully
        $this->renderable(function (Throwable $e, $request) {
            if (($e instanceof NotFoundHttpException || $e instanceof MethodNotAllowedHttpException) && !$request->expectsJson()) {
                return redirect('/');
            }
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
