<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        // courses are auto-scoped to the active period via ClientCourse global scope.
        $user->load(['profile', 'courses.progresses']);

        // Only show this semester's order so closed-period data is not accessible.
        $periodId = \App\Models\Period::activeId();
        $orders = $user->orders()
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->with('package')->latest()->get();
        $user->setRelation('orders', $orders);

        $latestOrder = $orders->firstWhere('payment_status', 'approved') ?: $orders->first();

        return view('client.dashboard', compact('user', 'latestOrder'));
    }
}
