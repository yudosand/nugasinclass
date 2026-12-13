<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientCourse;
use App\Models\Order;
use App\Models\Period;
use App\Models\Scopes\ActivePeriodScope;
use App\Models\User;
use App\Support\AcademicProgressSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SemesterController extends Controller
{
    public function index()
    {
        $active = Period::active();
        $periods = Period::orderByDesc('id')->get();
        $clientCount = User::where('role', 'client')->count();

        // Counts in the ACTIVE period only (archived periods are hidden by the global scope).
        $activeCourses = ClientCourse::count();
        $activeOrders = $active
            ? Order::where('period_id', $active->id)->count()
            : 0;

        return view('admin.semester.index', compact(
            'active', 'periods', 'clientCount', 'activeCourses', 'activeOrders'
        ));
    }

    public function show($period)
    {
        $period = Period::findOrFail($period);

        // Read-only archive: pull this period's courses regardless of the active-period scope.
        $courses = ClientCourse::withoutGlobalScope(ActivePeriodScope::class)
            ->where('period_id', $period->id)
            ->with(['progresses', 'user:id,name,nomor_hp'])
            ->orderBy('user_id')->orderBy('id')->get();

        $clients = $courses->groupBy('user_id')->map(fn ($group) => [
            'user' => $group->first()->user,
            'courses' => $group,
            'summary' => AcademicProgressSummary::forCourses($group),
        ])->values();

        $ordersCount = Order::where('period_id', $period->id)->count();

        return view('admin.semester.show', compact('period', 'clients', 'ordersCount'));
    }

    public function open(Request $request)
    {
        $data = $request->validate([
            'label' => 'required|string|max:255',
            'confirm' => 'required|string',
        ], [
            'label.required' => 'Nama periode baru wajib diisi (mis. "2026/2027 Genap").',
            'confirm.required' => 'Ketik kalimat konfirmasi untuk melanjutkan.',
        ]);

        if (trim(mb_strtoupper($data['confirm'])) !== 'BUKA SEMESTER BARU') {
            throw ValidationException::withMessages([
                'confirm' => 'Konfirmasi tidak cocok. Ketik persis: BUKA SEMESTER BARU',
            ]);
        }

        $resetClients = DB::transaction(function () use ($data) {
            // 1. Close every currently-active period (archive it; data stays but is hidden).
            Period::where('is_active', true)->update([
                'is_active' => false,
                'closed_at' => now(),
            ]);

            // 2. Open the new active period.
            Period::create([
                'label' => trim($data['label']),
                'is_active' => true,
                'opened_at' => now(),
            ]);
            Period::flushActive();

            // 3. "Tutup buku": every CLIENT must register & pay again for the new semester.
            //    Only role 'client' is affected — admins, marketing, and students (Study
            //    Tracker / Simulasi UAS) are untouched.
            $clients = User::where('role', 'client')->get();
            $resetClients = $clients->count();
            User::where('role', 'client')->update([
                'status' => 'pending_payment',
                'rejection_reason' => null,
            ]);
            DB::table('client_profiles')
                ->whereIn('user_id', $clients->pluck('id'))
                ->update(['is_onboarding_completed' => false]);

            return $resetClients;
        });

        return redirect()->route('admin.semester.index')->with(
            'success',
            "Semester baru '{$data['label']}' dibuka. {$resetClients} client direset — mereka harus daftar & bayar ulang. "
            . 'Data semester sebelumnya diarsipkan dan tidak lagi tampil.'
        );
    }
}
