<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobCategory;
use App\Support\PublicCatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = JobCategory::query()->withCount('jobVacancies');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->whereRaw('LOWER(name) LIKE ?', [$term]);
        }

        $categories = $query->orderBy('name')->get();

        return response()->json([
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:job_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah ada.',
        ]);

        $name = trim($validated['name']);
        $category = JobCategory::create([
            'name' => $name,
            'slug' => $this->generateUniqueSlug($name),
            'description' => $validated['description'] ?? null,
        ]);

        $category->loadCount('jobVacancies');
        PublicCatalogCache::bump();

        return response()->json([
            'message' => 'Kategori pekerjaan berhasil ditambahkan.',
            'category' => $category,
        ], 201);
    }

    public function update(Request $request, JobCategory $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('job_categories', 'name')->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah dipakai kategori lain.',
        ]);

        $name = trim($validated['name']);
        $updateData = [
            'name' => $name,
            'description' => $validated['description'] ?? null,
        ];

        if ($name !== $category->name) {
            $updateData['slug'] = $this->generateUniqueSlug($name, $category->id);
        }

        $category->update($updateData);
        PublicCatalogCache::bump();
        $category->refresh()->loadCount('jobVacancies');

        return response()->json([
            'message' => 'Kategori pekerjaan berhasil diperbarui.',
            'category' => $category,
        ]);
    }

    public function destroy(JobCategory $category): JsonResponse
    {
        $jobsCount = $category->jobVacancies()->count();
        if ($jobsCount > 0) {
            return response()->json([
                'message' => "Kategori tidak dapat dihapus karena masih digunakan oleh {$jobsCount} lowongan pekerjaan.",
            ], 422);
        }

        $category->delete();
        PublicCatalogCache::bump();

        return response()->json([
            'message' => 'Kategori pekerjaan berhasil dihapus.',
        ]);
    }

    private function generateUniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'kategori';
        $slug = $baseSlug;
        $counter = 2;

        while (
            JobCategory::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
