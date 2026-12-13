@extends('layouts.admin')
@section('title', 'Semester - Nugasin Class')
@section('content')
<div class="container-fluid py-3">
    <h3 class="fw-bold mb-1">Kelola Semester</h3>
    <p class="text-secondary">Buka semester baru (tutup buku): data lama diarsipkan, dan semua client harus daftar & bayar ulang.</p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-secondary small">Periode Aktif</div>
                    <div class="h4 fw-bold mb-0">{{ $active?->label ?? '—' }}</div>
                    @if ($active?->opened_at)
                        <div class="small text-secondary">Dibuka {{ $active->opened_at->format('d M Y') }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small">Matkul (periode aktif)</div>
                <div class="h4 fw-bold mb-0">{{ $activeCourses }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small">Total Client (akan direset)</div>
                <div class="h4 fw-bold mb-0">{{ $clientCount }}</div>
            </div></div>
        </div>
    </div>

    <div class="card border-danger mb-4">
        <div class="card-header bg-danger text-white fw-semibold">⚠️ Buka Semester Baru</div>
        <div class="card-body">
            <p class="mb-3">Tindakan ini akan:</p>
            <ul class="mb-3">
                <li>Menutup & mengarsipkan periode <strong>{{ $active?->label ?? '—' }}</strong> (matkul, progres, dan order lama tidak lagi tampil).</li>
                <li>Mereset <strong>{{ $clientCount }} client</strong> ke status <em>belum bayar</em> — mereka harus <strong>daftar & bayar ulang</strong>.</li>
                <li>Tidak menyentuh admin, marketing, maupun pengguna Study Tracker / Simulasi UAS.</li>
            </ul>

            <form method="POST" action="{{ route('admin.semester.open') }}" onsubmit="return confirm('Yakin buka semester baru? Semua client akan direset.');">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama periode baru</label>
                    <input type="text" name="label" value="{{ old('label') }}" class="form-control @error('label') is-invalid @enderror" placeholder="mis. 2026/2027 Genap" required>
                    @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Ketik <code>BUKA SEMESTER BARU</code> untuk konfirmasi</label>
                    <input type="text" name="confirm" class="form-control @error('confirm') is-invalid @enderror" autocomplete="off" required>
                    @error('confirm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-danger">Buka Semester Baru</button>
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
                        <td class="fw-semibold">
                            <a href="{{ route('admin.semester.show', $period->id) }}">{{ $period->label }}</a>
                        </td>
                        <td>
                            @if ($period->is_active)
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary">Arsip</span>
                            @endif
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
