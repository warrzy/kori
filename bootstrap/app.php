<?php

declare(strict_types=1);

use App\Modules\Billing\Http\Middleware\EnsurePlanFeature;
use App\Modules\Core\Http\Api\ApiExceptionRenderer;
use App\Modules\Core\Http\Middleware\EnsureCurrentCompany;
use App\Modules\Core\Http\Middleware\EnsureUserToken;
use App\Modules\Core\Http\Middleware\HandleInertiaRequests;
use App\Modules\Core\Http\Middleware\Idempotency;
use App\Modules\Hardware\Http\Middleware\AuthenticateTerminal;
use App\Modules\Platform\Http\Middleware\EnsurePlatformAdmin;
use App\Modules\Platform\Http\Middleware\RequirePlatformSecondFactor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        // Reverse proxy local / Docker uniquement — pas « * » (sinon spoof X-Forwarded-For
        // contourne les rate limits IP, dont création /souscription — revue sécu #30).
        $middleware->trustProxies(
            at: [
                '127.0.0.1',
                '::1',
                '10.0.0.0/8',
                '172.16.0.0/12',
                '192.168.0.0/16',
            ],
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX,
        );
        $middleware->throttleApi('api');
        $middleware->alias([
            'company' => EnsureCurrentCompany::class,
            'user.token' => EnsureUserToken::class,
            'terminal' => AuthenticateTerminal::class,
            'idempotent' => Idempotency::class,
            'plan.feature' => EnsurePlanFeature::class,
            'platform.admin' => EnsurePlatformAdmin::class,
            'platform.2fa' => RequirePlatformSecondFactor::class,
        ]);
        // L'entreprise active doit être connue AVANT la liaison des modèles de route,
        // sinon le scope d'entreprise (échec fermé) rendrait toute ressource introuvable.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: EnsureCurrentCompany::class,
        );
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || ($request->expectsJson() && ! $request->header('X-Inertia')),
        );

        // API v1 : format d'erreur standard { message, code, errors? } (docs/API.md).
        $exceptions->render(fn (Throwable $e, Request $request) => ApiExceptionRenderer::render($e, $request));

        // Pages d'erreur en français (R-GEN-01). En local, les erreurs 500 gardent la page de débogage.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            $handled = [403, 404, 419, 429, 503];
            if (! app()->hasDebugModeEnabled()) {
                $handled[] = 500;
            }

            if (in_array($status, $handled, true) && ! $request->expectsJson() && ! $request->is('api/*')) {
                if ($status === 419) {
                    return back()->with('warning', 'Votre session a expiré. Veuillez réessayer.');
                }

                return Inertia::render('Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
