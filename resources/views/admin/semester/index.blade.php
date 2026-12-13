@extends('layouts.admin')
@section('title', 'Semester - Nugasin Class')
@section('content')
<div class="container-fluid py-3">
    <h3 class="fw-bold mb-1">Kelola Semester</h3>
    <p class="text-secondary">Buka semester baru (tutup buku): semua akun client dihapus supaya mendaftar ulang dari awal. Riwayat keuangan/Cuanin tetap tersimpan.</p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small">Periode Aktif</div>
                <div class="h4 fw-bold mb-0">{{ $active?->label ?? '—' }}</div>
                @if ($active?->opened_at)<div class="small text-secondary">Dibuka {{ $active->opened_at->format('d M Y') }}</div>@endif
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small">Matkul (periode aktif)</div>
                <div class="h4 fw-bold mb-0">{{ $activeCourses }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small">Total Client (akan dihapus)</div>
                <div class="h4 fw-bold mb-0">{{ $clientCount }}</div>
            </div></div>
        </div>
    </div>

    <div class="card border-danger mb-4">
        <div class="card-header bg-danger text-white fw-semibold">⚠️ Buka Semester Baru</div>
        <div class="card-body">
            <p class="mb-3">Tindakan ini akan:</p>
            <ul class="mb-3">
                <li>Menutup & mengarsipkan periode <strong>{{ $active?->label ?? '—' }}</strong>.</li>
                <li><strong>Menghapus {{ $clientCount }} akun client</strong> beserta data akademiknya (matkul & progres). Mereka mendaftar ulang dari awal seperti client baru.</li>
                <li>Tidak menyentuh admin, marketing, pengguna Study Tracker / Simulasi UAS, maupun riwayat keuangan/Cuanin.</li>
            </ul>
            <p class="text-danger fw-semibold mb-3">Penghapusan ini permanen dan tidak bisa dibatalkan.</p>

            <form method="POST" action="{{ route('admin.semester.open') }}" onsubmit="return confirm('Yakin buka semester baru? SEMUA akun client akan DIHAPUS permanen.');">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama periode baru</label>
                    <input type="text" name="label" value="{{ old('label') }}" class="form-control @error('label') is-invalid @enderror" placeholder="mis. 2026/2027 Genap" required>
                    @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Ketik <code>HAPUS SEMUA CLIENT</code> untuk konfirmasi</label>
                    <input type="text" name="confirm" class="form-control @error('confirm') is-invalid @enderror" autocomplete="off" required>
                    @error('confirm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-danger">Buka Semester Baru</button>
            </form>
        </div>
    </div>

    <div class="card border-warning mb-4">
        <div class="card-header fw-semibold">Hapus semua akun client (tanpa buka periode)</div>
        <div class="card-body">
            <p class="mb-3">Gunakan ini untuk membersihkan sisa client semester lalu tanpa membuka periode baru. Sama seperti di atas: akun client + data akademik dihapus permanen, riwayat keuangan/Cuanin tetap aman.</p>
            <form method="POST" action="{{ route('admin.semester.purge') }}" onsubmit="return confirm('Yakin hapus SEMUA akun client sekarang? Permanen.');">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Ketik <code>HAPUS SEMUA CLIENT</code> untuk konfirmasi</label>
                    <input type="text" name="confirm" class="form-control" autocomplete="off" required>
                </div>
                <button type="submit" class="btn btn-outline-danger">Hapus Semua Client</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Riwayat Periode</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Periode</th><th>Status</th><th>Dibuka</th><th>Ditutup</th></tr></thead>
                <tbody>
                @forelse ($periods as $period)
                    <tr>
                        <td class="fw-semibold">{{ $period->label }}</td>
                        <td>
                            @if ($period->is_active)<span class="badge bg-success">Aktif</span>
                            @else<span class="badge bg-secondary">Arsip</span>@endif
                        </td>
                        <td>{{ $period->opened_at?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $period->closed_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-3">Belum ada periode.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
