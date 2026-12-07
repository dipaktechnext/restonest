<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CatchExceptions
{
    use ApiResponse;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (Throwable $exception) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                throw $exception;
            }

            report($exception);

            return $this->errorResponse('An unexpected error occurred.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
