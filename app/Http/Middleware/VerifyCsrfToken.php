<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    public function handle($request, \Closure $next)
    {
        try {
            $response = parent::handle($request, $next);
        } catch (\Illuminate\Session\TokenMismatchException $exception) {
            if (!$request->is('login', 'admin/receipts', 'admin/receipts/*', 'admin/expense-receipts*', 'admin/reimbursements*')) {
                throw $exception;
            }

            $message = 'A sessão mudou ou expirou. O pedido não foi enviado. Atualize a página e tente novamente.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message, 'errors' => ['file' => [$message]]], 419);
            }

            return $request->user()
                ? redirect()->route('admin.home')->with('error_message', $message)
                : redirect()->route('login')->with('message', $message);
        }

        if ($request->isMethod('GET') && $request->is('login', 'admin', 'admin/receipts/*', 'admin/financial-statements*', 'form-session')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
    ];
}
