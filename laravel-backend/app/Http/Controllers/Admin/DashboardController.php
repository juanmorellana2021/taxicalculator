<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverDocument;
use App\Models\DriverSetting;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();

        $stats = [
            'drivers' => User::where('role', 'driver')->count(),
            'passengers' => User::where('role', 'passenger')->count(),
            'new_users_7d' => User::where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'online_drivers' => DriverSetting::where('is_available', true)
                ->where('location_updated_at', '>=', $now->copy()->subMinutes(5))
                ->count(),
            'active_rides' => RideRequest::whereIn('status', ['requested', 'accepted', 'in_progress'])->count(),
            'rides_today' => RideRequest::whereDate('created_at', $now->toDateString())->count(),
            'completed_rides' => RideRequest::where('status', 'completed')->count(),
            'pending_reviews' => DriverDocument::where('status', DriverDocument::STATUS_PENDING)->count(),
            'overdue_drivers' => User::query()
                ->where('role', 'driver')
                ->where('driver_documents_due_at', '<', $now)
                ->where(function ($query) {
                    $query->whereDoesntHave('driverDocuments', fn ($docs) => $docs
                        ->where('type', 'dni')->where('status', DriverDocument::STATUS_APPROVED))
                        ->orWhereDoesntHave('driverDocuments', fn ($docs) => $docs
                            ->where('type', 'license')->where('status', DriverDocument::STATUS_APPROVED));
                })
                ->count(),
        ];

        $pendingDocuments = DriverDocument::query()
            ->with('user:id,name,email,phone,role')
            ->where('status', DriverDocument::STATUS_PENDING)
            ->oldest('created_at')
            ->limit(100)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'pendingDocuments' => $pendingDocuments,
        ]);
    }
}
