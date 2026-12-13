@extends('layouts.admin')
@section('title', 'Arsip ' . $period->label . ' - Nugasin Class')
@section('content')
@php
    $badge = fn ($status) => $status === 'Selesai' ? 'bg-success'
        : ($status === 'Belum Dikerjakan' || $status === null ? 'bg-secondary' : 'bg-warning text-dark');
@endphp
<div class="container-fluid py-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
        <h3 class="fw-bold mb-0">Arsip Semester — {{ $period->label }}</h3>
        <a href="{{ route('admin.semester.index') }}" class="btn btn-sm btn-outline-secondary">← Kembali</a>
    </div>
    <p class="text-secondary">
        @if ($period->is_active)
            <span class="badge bg-success">Periode Aktif</span>
        @else
            <span class="badge bg-secondary">Arsip</span>
        @endif
        &nbsp;Dibuka {{ $period->opened_at?->format('d M Y') ?? '—' }}
        @if ($period->closed_at) · Ditutup {{ $period->closed_at->format('d M Y') }} @endif
        · {{ count($clients) }} client · {{ $ordersCount }} order
    </p>
    <p class="text-secondary small">Tampilan hanya-baca. Diskusi (D) &amp; Tugas (T) per sesi 1–8.</p>

    @forelse ($clients as $client)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">{{ $client['user']?->name ?? 'Client' }}
                    <span class="text-secondary small">{{ $client['user']?->nomor_hp }}</span>
                </span>
                <span class="small text-secondary">Sesi terakhir {{ $client['summary']['latest'] }} · Selesai s/d {{ $client['summary']['completed'] }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle text-center">
                    <thead>
                        <tr>
                            <th class="text-start">Mata Kuliah</th>
                            @for ($s = 1; $s <= 8; $s++)<th>Sesi {{ $s }}</th>@endfor
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($client['courses'] as $course)
                            @php $rows = $course->progresses->keyBy('session_number'); @endphp
                            <tr>
                                <td class="text-start fw-semibold">
                                    {{ $course->course_name }}
                                    @if ($course->course_code)<span class="text-secondary small">({{ $course->course_code }})</span>@endif
                                </td>
                                @for ($s = 1; $s <= 8; $s++)
                                    @php $r = $rows->get($s); @endphp
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge {{ $badge($r?->discussion_status) }}" title="Diskusi">D{{ $r?->discussion_score !== null ? ' '.$r->discussion_score : '' }}</span>
                                            <span class="badge {{ $badge($r?->assignment_status) }}" title="Tugas">T{{ $r?->assignment_score !== null ? ' '.$r->assignment_score : '' }}</span>
                                        </div>
                                    </td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="alert alert-secondary">Tidak ada data matkul pada periode ini.</div>
    @endforelse
</div>
@endsection
