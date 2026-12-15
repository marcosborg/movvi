<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FormSessionController extends Controller
{
    public static function context(): string
    {
        if (auth()->guest()) {
            return 'guest';
        }

        return hash_hmac('sha256', json_encode([
            auth()->id(), session('company_id'), session('driver_id'),
        ]), config('app.key'));
    }

    public function __invoke(Request $request)
    {
        abort_unless($request->ajax(), 404);

        return response()->json(['context' => self::context(), 'token' => csrf_token()]);
    }
}
