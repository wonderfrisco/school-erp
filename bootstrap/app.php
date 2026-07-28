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

        // Register all middleware aliases in one call
        $middleware->alias([
            'SetActiveTenant'       => \App\Http\Middleware\SetActiveTenant::class,
            'SetKioskTenant'        => \App\Http\Middleware\SetKioskTenant::class,
            'auth.parent'           => \App\Http\Middleware\AuthenticateParent::class,
            'force.password.change' => \App\Http\Middleware\ForcePasswordChange::class,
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
    })->create();
