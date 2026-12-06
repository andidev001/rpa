<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function respondOk(Request $request, string $message, ?string $route = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'message' => $message]);
        }

        return ($route ? redirect()->route($route) : back())->with('success', $message);
    }
}
