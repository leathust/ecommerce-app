<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorefrontSearchSuggestionRequest;
use App\Services\StorefrontCatalogService;

class StorefrontSearchController extends Controller
{
    public function suggestions(StorefrontSearchSuggestionRequest $request, StorefrontCatalogService $catalog)
    {
        $query = (string) ($request->validated()['q'] ?? '');
        $suggestions = $catalog->suggestions($query, app()->getLocale());

        return response()->json([
            'data' => $suggestions,
            'meta' => [
                'query' => $query,
                'count' => count($suggestions),
                'limit' => 10,
            ],
        ]);
    }
}
