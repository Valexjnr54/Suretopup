<?php

namespace App\Services;

use App\Enums\HttpStatus;
use App\Helpers\Providers;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Exceptions\RegisterErrorViewPaths;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Throwable;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ExceptionHandler
{
    protected static ?Request $request = null;
    protected static ?string $message = null;

    /**
     * Render an exception into an HTTP response.
     *
     * @param Request $request
     * @param Throwable $e
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public static function render($request, Throwable $e)
    {
        static::$request = $request;

        // Handle API requests
        if (static::isApiRequest($request)) {
            return static::renderApiException($e);
        }

        // Handle web requests for HTTP exceptions (excluding 401)
        if (static::isHttpException($e) && $e->getStatusCode() !== 401) {
            return static::renderWebException($e);
        }

        // Fallback - let Laravel handle it
        return app(Handler::class)->render($request, $e);
    }

    /**
     * Check if the request is an API request.
     */
    protected static function isApiRequest(Request $request): bool
    {
        return $request->isXmlHttpRequest() || $request->is('api/*');
    }

    /**
     * Render API exception as JSON response.
     */
    protected static function renderApiException(Throwable $e): \Illuminate\Http\JsonResponse
    {
        $message = static::getExceptionMessage($e);
        $plainMessage = $e->getMessage();

        // Handle abort() function calls
        if (static::isAbortCall($e)) {
            static::$message = $e->getMessage();
        }

        return match (true) {
            $e instanceof NotFoundHttpException,
            $e instanceof ModelNotFoundException => static::renderNotFound($e, $message),
            
            $e instanceof \Spatie\Permission\Exceptions\UnauthorizedException,
            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException,
            $e->getCode() === HttpStatus::FORBIDDEN => static::renderForbidden($plainMessage),
            
            $e instanceof AuthenticationException,
            $e instanceof UnauthorizedHttpException => static::renderUnauthorized(),
            
            $e instanceof MethodNotAllowedHttpException => static::renderMethodNotAllowed(),
            
            $e instanceof ValidationException => static::renderValidationException($e),
            
            $e instanceof UnprocessableEntityHttpException => static::renderUnprocessableEntity(),
            
            $e instanceof ThrottleRequestsException => static::renderThrottleException(),
            
            default => static::renderServerError($message),
        };
    }

    /**
     * Get formatted exception message with file and line information.
     */
    protected static function getExceptionMessage(Throwable $e): string
    {
        $lineInfo = '';
        
        if (method_exists($e, 'getFile')) {
            $lineInfo .= ' in '.$e->getFile();
        }
        
        if (method_exists($e, 'getLine')) {
            $lineInfo .= ' on line '.$e->getLine();
        }

        $baseMessage = method_exists($e, 'getMessage') 
            ? $e->getMessage() 
            : 'An error occurred';

        return $baseMessage . $lineInfo;
    }

    /**
     * Check if exception was caused by abort() call.
     */
    protected static function isAbortCall(Throwable $e): bool
    {
        return (bool) collect($e->getTrace() ?? [])
            ->firstWhere('function', 'abort');
    }

    /**
     * Render not found exception.
     */
    protected static function renderNotFound(Throwable $e, string $message): \Illuminate\Http\JsonResponse
    {
        $prefix = $e instanceof ModelNotFoundException 
            ? str($e->getModel())->afterLast('\\')->lower() 
            : '';

        $finalMessage = str($message)->contains('The route')
            ? str($message)->before('.')->append('.')
            : HttpStatus::message(HttpStatus::NOT_FOUND);

        return static::renderException(
            (string) $finalMessage->replace('resource', $prefix ?: 'resource'),
            HttpStatus::NOT_FOUND
        );
    }

    /**
     * Render forbidden exception.
     */
    protected static function renderForbidden(?string $message): \Illuminate\Http\JsonResponse
    {
        return static::renderException(
            $message ?: HttpStatus::message(HttpStatus::FORBIDDEN),
            HttpStatus::FORBIDDEN
        );
    }

    /**
     * Render unauthorized exception.
     */
    protected static function renderUnauthorized(): \Illuminate\Http\JsonResponse
    {
        return static::renderException(
            HttpStatus::message(HttpStatus::UNAUTHORIZED),
            HttpStatus::UNAUTHORIZED
        );
    }

    /**
     * Render method not allowed exception.
     */
    protected static function renderMethodNotAllowed(): \Illuminate\Http\JsonResponse
    {
        return static::renderException(
            HttpStatus::message(HttpStatus::METHOD_NOT_ALLOWED),
            HttpStatus::METHOD_NOT_ALLOWED
        );
    }

    /**
     * Render validation exception.
     */
    protected static function renderValidationException(ValidationException $e): \Illuminate\Http\JsonResponse
    {
        return static::renderException(
            $e->getMessage(),
            HttpStatus::UNPROCESSABLE_ENTITY,
            ['errors' => $e->errors()]
        );
    }

    /**
     * Render unprocessable entity exception.
     */
    protected static function renderUnprocessableEntity(): \Illuminate\Http\JsonResponse
    {
        return static::renderException(
            HttpStatus::message(HttpStatus::UNPROCESSABLE_ENTITY),
            HttpStatus::UNPROCESSABLE_ENTITY
        );
    }

    /**
     * Render throttle exception.
     */
    protected static function renderThrottleException(): \Illuminate\Http\JsonResponse
    {
        return static::renderException(
            HttpStatus::message(HttpStatus::TOO_MANY_REQUESTS),
            HttpStatus::TOO_MANY_REQUESTS
        );
    }

    /**
     * Render server error exception.
     */
    protected static function renderServerError(string $message): \Illuminate\Http\JsonResponse
    {
        // Only include full error details in development
        $finalMessage = config('app.debug') 
            ? $message 
            : HttpStatus::message(HttpStatus::SERVER_ERROR);

        return static::renderException($finalMessage, HttpStatus::SERVER_ERROR);
    }

    /**
     * Render web exception as HTML response.
     */
    protected static function renderWebException(HttpExceptionInterface $e)
    {
        static::registerErrorViewPaths();

        return response()->view(
            'errors.generic',
            [
                'message' => $e->getMessage(),
                'code' => $e->getStatusCode(),
            ],
            $e->getStatusCode()
        );
    }

    /**
     * Render standardized exception response.
     */
    protected static function renderException(string $msg, int $code = 404, array $misc = []): \Illuminate\Http\JsonResponse
    {
        return Providers::response()->error([
            'message' => static::$message ?? $msg,
            ...array_merge($misc, ['data' => new \stdClass()]),
        ], $code);
    }

    /**
     * Determine if the given exception is an HTTP exception.
     */
    protected static function isHttpException(Throwable $e): bool
    {
        return $e instanceof HttpExceptionInterface;
    }

    /**
     * Register the error template hint paths.
     */
    protected static function registerErrorViewPaths(): void
    {
        (new RegisterErrorViewPaths())();
    }
}