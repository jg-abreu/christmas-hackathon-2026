<?php

namespace App\Http\Controllers;

use App\Support\StreetSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StreetController extends Controller
{
    public function index(Request $request, StreetSearch $search): JsonResponse
    {
        return response()
            ->json(['streets' => $search->search((string) $request->query('q', ''))])
            ->header('Cache-Control', 'private, max-age=3600');
    }
}
