<?php

use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\FlatQuery;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->web(prepend: [FlatQuery::class], append: [EnsureActive::class]);
        // a changed password ends the sessions that were opened with the old one
        $middleware->authenticateSessions();
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // two identical submits at the same moment: the second hits a unique key
        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            if ($request->isMethod('GET') || $request->expectsJson()) {
                return null;
            }

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'অনুরোধটি একই সময়ে দুবার পৌঁছেছে। একবার দেখে নিয়ে প্রয়োজনে আবার চেষ্টা করুন।');
        });
    })->create();
