<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $stats = [
            'total_users' => User::count(),
            'total_applicants' => User::where('role', 'pelamar')->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'total_companies' => Company::count(),
            'verified_companies' => Company::where('is_verified', true)->count(),
            'unverified_companies' => Company::where('is_verified', false)->count(),
            'total_categories' => JobCategory::count(),
            'total_jobs' => JobVacancy::count(),
            'published_jobs' => JobVacancy::where('status', 'published')->count(),
            'total_applications' => JobApplication::count(),
        ];

        $recentJobs = JobVacancy::query()
            ->with(['company:id,name,is_verified', 'category:id,name'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentUsers = User::query()
            ->select('id', 'name', 'email', 'role', 'is_active', 'created_at')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return response()->json([
            'stats' => $stats,
            'recent_jobs' => $recentJobs,
            'recent_users' => $recentUsers,
        ]);
    }
}
