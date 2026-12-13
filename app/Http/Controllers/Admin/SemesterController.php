<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientCourse;
use App\Models\Order;
use App\Models\Period;
use App\Models\User;
use App\Support\ClientPurge;
use App\Support\CuaninSchema;
use App\Support\Cuanin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SemesterController extends Controller
{
    /** The semester tools delete all clients — restrict them to the owner only. */
    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Khusus pemilik.');
    }

    public function index()
    {
        $this->authorizeOwner();
        $active = Period::active();
        $periods = Period::orderByDesc('id')->get();
        $clientCount = User::where('role', 'client')->count();
        $activeCourses = ClientCourse::count();
        $activeOrders = $active ? Order::where('period_id', $active->id)->count() : 0;

        return view('admin.semester.index', compact(
            'active', 'periods', 'clientCount', 'activeCourses', 'activeOrders'
        ));
    }

    public function open(Request $request)
    {
        $this->authorizeOwner();
        $data = $this->validateConfirmation($request, ['label' => 'required|string|max:255']);

        $paths = DB::transaction(function () use ($data) {
            if (CuaninSchema::ready()) {
                Cuanin::lock();
            }

            // Close + archive every active period, then open the new one.
            Period::where('is_active', true)->update(['is_active' => false, 'closed_at' => now()]);
            Period::create(['label' => trim($data['label']), 'is_active' => true, 'opened_at' => now()]);
            Period::flushActive();

            // "Tutup buku": delete every client so they register from scratch next
            // semester. Admins, marketing and students are untouched; Cuanin history survives.
            return ClientPurge::deleteAll();
        });

        ClientPurge::cleanupProofs($paths);

        return redirect()->route('admin.semester.index')->with(
            'success',
            "Semester baru '{$data['label']}' dibuka. Semua akun client dihapus — mereka mendaftar ulang dari awal. "
            . 'Riwayat keuangan/Cuanin tetap tersimpan.'
        );
    }

    public function purgeClients(Request $request)
    {
        $this->authorizeOwner();
        $this->validateConfirmation($request);

        $paths = DB::transaction(function () {
            if (CuaninSchema::ready()) {
                Cuanin::lock();
            }

            return ClientPurge::deleteAll();
        });

        ClientPurge::cleanupProofs($paths);

        return redirect()->route('admin.semester.index')
            ->with('success', 'Semua akun client dihapus. Riwayat keuangan/Cuanin tetap tersimpan.');
    }

    /**
     * Shared typed-confirmation guard for the two destructive actions.
     */
    private function validateConfirmation(Request $request, array $extra = []): array
    {
        $data = $request->validate($extra + ['confirm' => 'required|string'], [
            'label.required' => 'Nama periode baru wajib diisi (mis. "2026/2027 Genap").',
            'confirm.required' => 'Ketik kalimat konfirmasi untuk melanjutkan.',
        ]);

        if (trim(mb_strtoupper($data['confirm'])) !== 'HAPUS SEMUA CLIENT') {
            throw ValidationException::withMessages([
                'confirm' => 'Konfirmasi tidak cocok. Ketik persis: HAPUS SEMUA CLIENT',
            ]);
        }

        return $data;
    }
}
