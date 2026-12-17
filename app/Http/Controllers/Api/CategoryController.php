<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobCategory;
use App\Support\PublicCatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Cache::remember(
            PublicCatalogCache::key('categories'),
            300,
            static fn (): array => JobCategory::query()
                ->withCount([
                    'jobVacancies as active_jobs_count' => fn ($query) => $query->active(),
                ])
                ->orderBy('name')
                ->get()
                ->toArray()
        );

        return response()->json([
            'categories' => $categories,
        ]);
    }
}
