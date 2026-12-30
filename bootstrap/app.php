<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withProviders([
        App\Providers\RepositoryServiceProvider::class,
        App\Providers\EventServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {

        // Gateways post here server-to-server; authenticity is checked by
        // signature (Paystack) or by asking the gateway (Hubtel).
        $middleware->validateCsrfTokens(except: ['paystack/webhook', 'webhooks/sms/*']);

        // Register all middleware aliases in one call
        $middleware->alias([
            'SetActiveTenant'       => \App\Http\Middleware\SetActiveTenant::class,
            'SetKioskTenant'        => \App\Http\Middleware\SetKioskTenant::class,
            'auth.parent'           => \App\Http\Middleware\AuthenticateParent::class,
            'auth.alumni'           => \App\Http\Middleware\AuthenticateAlumni::class,
            'force.password.change' => \App\Http\Middleware\ForcePasswordChange::class,
            'school.required'       => \App\Http\Middleware\RequireSchoolContext::class,
        ]);

        // Apply SetActiveTenant to all web routes
        $middleware->web(append: [
            \App\Http\Middleware\SetActiveTenant::class,
        ]);

        // Redirect unauthenticated users to the correct login per guard
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if (str_starts_with($request->path(), 'student-portal')) {
                return route('student.login');
            }
            if (str_starts_with($request->path(), 'parent-portal')) {
                return route('parent.login');
            }
            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            return redirect()->back()->withInput($request->except('password'))->with('error', 'Session expired. Please try again.');
        });
    })
    // Listeners are registered explicitly in App\Providers\EventServiceProvider::$listen.
    // Auto-discovery registered each of them a second time, so every event (SMS, receipts,
    // audit entries) fired twice.
    ->withEvents(discover: false)
    ->create();
