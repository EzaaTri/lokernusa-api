<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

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
            'trends' => [
                'monthly' => $this->buildMonthlyTrends(),
            ],
            'recent_jobs' => $recentJobs,
            'recent_users' => $recentUsers,
        ]);
    }

    private function buildMonthlyTrends(): array
    {
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $since = now()->startOfMonth()->subMonths(5);
        $buckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $key = $date->format('Y-m');
            $buckets[$key] = [
                'month' => $key,
                'label' => $monthNames[(int) $date->format('n')].' '.$date->format('y'),
                'jobs' => 0,
                'applications' => 0,
                'users' => 0,
            ];
        }

        foreach (JobVacancy::where('created_at', '>=', $since)->pluck('created_at') as $createdAt) {
            $key = Carbon::parse($createdAt)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['jobs']++;
            }
        }

        foreach (JobApplication::where('created_at', '>=', $since)->pluck('created_at') as $createdAt) {
            $key = Carbon::parse($createdAt)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['applications']++;
            }
        }

        foreach (User::where('created_at', '>=', $since)->pluck('created_at') as $createdAt) {
            $key = Carbon::parse($createdAt)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['users']++;
            }
        }

        return array_values($buckets);
    }
}
