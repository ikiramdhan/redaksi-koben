<?php

use App\Http\Middleware\Peran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['peran' => Peran::class]);
        $middleware->appendToGroup('web', \App\Http\Middleware\AkunAktif::class);
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Aturan yang dilanggar (409/422) kembali ke halaman asal dengan pesan, bukan halaman galat.
        $exceptions->render(function (HttpException $e, Request $r) {
            if ($r->expectsJson() || ! in_array($e->getStatusCode(), [409, 419, 422], true) || $r->isMethod('GET')) return null;
            $pesan = $e->getPrevious() instanceof TokenMismatchException ? 'Halaman sudah terlalu lama terbuka. Coba sekali lagi.' : $e->getMessage();

            return back()->withInput($r->except('password', 'password_confirmation'))->with('gagal', $pesan);
        });
    })->create();
