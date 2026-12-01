<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private readonly SearchService $searchService,
    ) {}

    public function index(Request $request): View
    {
        $query = (string) $request->query('q', '');
        $results = $this->searchService->search($request->user(), $query, 20);

        return view('search.index', [
            'results' => $results,
            'query' => $query,
        ]);
    }

    public function api(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
        ]);

        $results = $this->searchService->search($request->user(), (string) $request->query('q', ''), 8);

        return response()->json($results);
    }
}
