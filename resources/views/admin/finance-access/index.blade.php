@extends('adminlte::page')

@section('title', 'SIPekan | Akses keuangan')

@section('content_header')
    <h1>Akses laporan keuangan</h1>
    <div class="sp-muted mt-1" style="max-width:80ch">
        Jika ditutup, pegawai di Business Unit itu tidak bisa lagi membuka Keuangan personal, Keuangan travel, slip gaji,
        riwayat gaji, saldo di Beranda, dan Keuangan departemen. Mereka diarahkan ke {{ config('sipekan.portal.name') }}.
        Mereka tetap bisa masuk dan membaca pengumuman. Admin tidak terpengaruh.
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                <tr><th>Business Unit</th><th>Kode</th><th class="text-right">Pengguna aktif</th><th>Laporan keuangan</th><th class="text-right">Tindakan</th></tr>
                </thead>
                <tbody>
                @foreach($wilayah as $w)
                    @php($lock = $locks[$w->id] ?? null)
                    <tr>
                        <td><strong style="font-weight:500">{{ $w->nama }}</strong></td>
                        <td><span class="sp-badge accent">{{ $w->short_code }}</span></td>
                        <td class="text-right sp-num">{{ $userCounts[$w->id] ?? 0 }}</td>
                        <td>
                            @if($lock)
                                <span class="sp-badge danger">Ditutup</span>
                                <div class="sp-faint" style="font-size:12px">
                                    {{ $lock->created_at ? $lock->created_at->locale('id')->translatedFormat('d M Y, H.i') : '' }}
                                    @if($lock->locker) · {{ $lock->locker->name }} @endif
                                </div>
                            @else
                                <span class="sp-badge success">Terbuka</span>
                            @endif
                        </td>
                        <td class="text-right" style="white-space:nowrap">
                            @if($lock)
                                <form action="{{ route('admin.finance-access.unlock', $w) }}" method="post" class="d-inline">@csrf
                                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-lock-open"></i> Buka kembali</button>
                                </form>
                            @else
                                <button type="button" class="btn btn-sm btn-danger" data-lock-open="{{ $w->id }}" aria-expanded="false" aria-controls="lockForm{{ $w->id }}">
                                    <i class="fas fa-lock"></i> Tutup akses
                                </button>
                            @endif
                        </td>
                    </tr>
                    @unless($lock)
                        <tr id="lockForm{{ $w->id }}" hidden>
                            <td colspan="5" style="background:var(--sp-danger-soft)">
                                <form action="{{ route('admin.finance-access.lock', $w) }}" method="post" class="d-flex flex-column" style="gap:10px">
                                    @csrf
                                    <strong>Tutup laporan keuangan untuk {{ $w->nama }} ({{ $w->short_code }})?</strong>
                                    <ul class="mb-0 pl-3" style="font-size:13.5px">
                                        <li>Menu Keuangan dan slip gaji disembunyikan untuk {{ $userCounts[$w->id] ?? 0 }} pengguna aktif.</li>
                                        <li>Kartu saldo dan riwayat gaji di Beranda diganti pemberitahuan ke {{ config('sipekan.portal.name') }}.</li>
                                        <li>Membuka alamat halaman keuangan secara langsung juga ditolak.</li>
                                        <li>Bisa dibuka kembali kapan saja dari halaman ini.</li>
                                    </ul>
                                    <label class="sp-check m-0"><input type="checkbox" name="konfirmasi" value="1" required> Saya mengerti dan ingin menutup akses ini</label>
                                    <div class="d-flex" style="gap:8px">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-lock"></i> Ya, tutup akses</button>
                                        <button type="button" class="btn btn-default btn-sm" data-lock-cancel="{{ $w->id }}">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endunless
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="sp-faint" style="font-size:12.5px"><i class="fas fa-history mr-1"></i>Setiap penutupan dan pembukaan kembali tercatat di <a href="{{ route('admin.activity.index', ['aksi' => 'lock']) }}">Log aktivitas</a>.</p>

    {{-- ================= Keuangan departemen (kepala departemen) ================= --}}
    <div id="keuangan-departemen" class="d-flex flex-wrap align-items-end justify-content-between mt-4 mb-2" style="gap:12px">
        <div>
            <h2 style="font-size:20px;margin:0">Keuangan departemen</h2>
            <div class="sp-muted mt-1" style="max-width:80ch">
                Tutup akses kepala departemen ke menu Keuangan departemen (anggaran dan realisasi departemen),
                tanpa menutup keuangan personal pegawai di Business Unit itu. Hanya departemen yang sudah punya kepala departemen yang ditampilkan.
            </div>
        </div>
        <form method="get" action="{{ route('admin.finance-access.index') }}" class="d-flex align-items-center" style="gap:8px">
            <label for="deptBu" class="m-0 sp-muted" style="font-size:13px">Business Unit</label>
            <select id="deptBu" name="bu" class="custom-select custom-select-sm" style="width:auto" onchange="this.form.submit()">
                @foreach($deptBuList as $w)
                    <option value="{{ $w->id }}" @selected(optional($deptBu)->id === $w->id)>{{ $w->short_code }} · {{ $w->nama }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-default btn-sm">Tampilkan</button></noscript>
        </form>
    </div>

    @if($deptBu)
        @if($deptBuLocked)
            <div class="sp-fp-notice mb-2" role="status">
                <span class="sp-stat-icon"><i class="fas fa-lock"></i></span>
                <div>Laporan keuangan {{ $deptBu->nama }} sudah ditutup di tabel atas, jadi semua Keuangan departemen di Business Unit ini ikut tertutup.</div>
            </div>
        @elseif($deptBudgetHidden)
            <div class="sp-fp-notice mb-2" role="status">
                <span class="sp-stat-icon"><i class="fas fa-eye-slash"></i></span>
                <div>Anggaran departemen {{ $deptBu->nama }} memang disembunyikan dari kepala departemen (pengaturan sipekan), jadi menu ini sudah tidak tampil bagi mereka.</div>
            </div>
        @endif

        @php($lockedCount = $departemen->filter->isFinanceLockedDirectly()->count())
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:8px">
                <span class="sp-muted" style="font-size:13.5px">
                    {{ $departemen->count() }} departemen · <span class="sp-num">{{ $lockedCount }}</span> nonaktif
                </span>
                <div class="d-flex flex-wrap" style="gap:8px">
                    @if($lockedCount > 0)
                        <form action="{{ route('admin.finance-access.dept.unlock-all', $deptBu) }}" method="post" class="d-inline">@csrf
                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-lock-open"></i> Aktifkan semua</button>
                        </form>
                    @endif
                    @if($lockedCount < $departemen->count())
                        <button type="button" class="btn btn-sm btn-danger" data-lock-open="dept-all" aria-expanded="false" aria-controls="lockFormdept-all">
                            <i class="fas fa-lock"></i> Nonaktifkan semua
                        </button>
                    @endif
                </div>
            </div>
            <div id="lockFormdept-all" hidden style="background:var(--sp-danger-soft);padding:14px 16px">
                <form action="{{ route('admin.finance-access.dept.lock-all', $deptBu) }}" method="post" class="d-flex flex-column" style="gap:10px">
                    @csrf
                    <strong>Tutup Keuangan departemen untuk semua departemen di {{ $deptBu->nama }} ({{ $deptBu->short_code }})?</strong>
                    <ul class="mb-0 pl-3" style="font-size:13.5px">
                        <li>{{ $departemen->count() - $lockedCount }} kepala departemen tidak bisa membuka Keuangan departemen lagi.</li>
                        <li>Keuangan personal pegawai di Business Unit ini tidak ikut ditutup.</li>
                        <li>Bisa dibuka kembali kapan saja, satu per satu atau sekaligus.</li>
                    </ul>
                    <label class="sp-check m-0"><input type="checkbox" name="konfirmasi" value="1" required> Saya mengerti dan ingin menutup akses ini</label>
                    <div class="d-flex" style="gap:8px">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-lock"></i> Ya, nonaktifkan semua</button>
                        <button type="button" class="btn btn-default btn-sm" data-lock-cancel="dept-all">Batal</button>
                    </div>
                </form>
            </div>
            <div class="card-body p-0 table-responsive">
                @if($departemen->isEmpty())
                    <div class="sp-empty p-4">Belum ada departemen dengan kepala departemen di Business Unit ini.</div>
                @else
                    <table class="table mb-0">
                        <thead>
                        <tr><th>Departemen</th><th>Kepala departemen</th><th>Keuangan departemen</th><th class="text-right">Tindakan</th></tr>
                        </thead>
                        <tbody>
                        @foreach($departemen as $dep)
                            <tr>
                                <td><strong style="font-weight:500">{{ $dep->nama_departemen }}</strong></td>
                                <td>{{ optional($dep->user)->name ?? '—' }}</td>
                                <td>
                                    @if($dep->isFinanceLockedDirectly())
                                        <span class="sp-badge danger">Nonaktif</span>
                                        <div class="sp-faint" style="font-size:12px">
                                            {{ $dep->finance_locked_at->locale('id')->translatedFormat('d M Y, H.i') }}
                                            @if($dep->financeLocker) · {{ $dep->financeLocker->name }} @endif
                                        </div>
                                    @elseif($deptBuLocked)
                                        <span class="sp-badge danger">Nonaktif (ikut BU)</span>
                                    @else
                                        <span class="sp-badge success">Aktif</span>
                                    @endif
                                </td>
                                <td class="text-right" style="white-space:nowrap">
                                    @if($dep->isFinanceLockedDirectly())
                                        <form action="{{ route('admin.finance-access.dept.unlock', $dep->id) }}" method="post" class="d-inline">@csrf
                                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-lock-open"></i> Aktifkan</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.finance-access.dept.lock', $dep->id) }}" method="post" class="d-inline" onsubmit="return confirm('Nonaktifkan Keuangan departemen untuk departemen ini?')">@csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-lock"></i> Nonaktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    @endif
@stop

@push('js')
<script>
document.querySelectorAll('[data-lock-open]').forEach(function (b) {
    b.addEventListener('click', function () {
        var row = document.getElementById('lockForm' + b.dataset.lockOpen);
        row.hidden = !row.hidden;
        b.setAttribute('aria-expanded', String(!row.hidden));
    });
});
document.querySelectorAll('[data-lock-cancel]').forEach(function (b) {
    b.addEventListener('click', function () {
        document.getElementById('lockForm' + b.dataset.lockCancel).hidden = true;
        var open = document.querySelector('[data-lock-open="' + b.dataset.lockCancel + '"]');
        if (open) open.setAttribute('aria-expanded', 'false');
    });
});
</script>
@endpush
