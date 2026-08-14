<?php

namespace Systha\Jwellery\Domains\Example\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ExampleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Jwellery package API is working.',
        ]);
    }
}
