<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Departemen;
use App\Models\FinanceLock;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\ActivityTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Menu Admin > Akses keuangan: tutup/buka laporan keuangan per Business Unit. */
class FinanceAccessController extends Controller
{
    public function __construct(private ActivityTracker $tracker)
    {
        $this->middleware(['auth', 'can:administrator']);
    }

    public function index(Request $request)
    {
        $admin = Auth::user();
        $managed = $admin->managedWilayahIds();
        $counts = User::where('type', 'user')->where('status', 1)
            ->selectRaw('wilayah_id, COUNT(*) AS n')->groupBy('wilayah_id')->pluck('n', 'wilayah_id');

        return view('admin.finance-access.index', [
            // Admin wilayah hanya melihat Business Unit yang ia kelola
            'wilayah' => Wilayah::when($managed !== null, fn ($q) => $q->whereIn('id', $managed ?: [0]))
                ->orderBy('id')->get(['id', 'nama', 'kode', 'english_name']),
            'locks' => FinanceLock::with('locker:id,name')->get()->keyBy('wilayah_id'),
            'userCounts' => $counts,
        ] + $this->departemenData($request, $admin));
    }

    public function lock(Request $request, Wilayah $wilayah)
    {
        abort_unless(Auth::user()->managesWilayah($wilayah->id), 403, 'Wilayah ini di luar wewenang Anda.');
        $request->validate(['konfirmasi' => ['accepted']], ['konfirmasi.accepted' => 'Centang konfirmasi terlebih dahulu.']);
        FinanceLock::firstOrCreate(['wilayah_id' => $wilayah->id], ['locked_by' => Auth::id()]);
        FinanceLock::forgetCache();
        $this->tracker->adminAction(Auth::user(), 'lock', 'menutup laporan keuangan ' . $wilayah->nama . ' (' . $wilayah->short_code . ')', $request);
        alert()->success('Akses ditutup', 'Laporan keuangan ' . $wilayah->nama . ' tidak bisa dibuka lagi oleh pegawai.');
        return redirect()->route('admin.finance-access.index');
    }

    /* ------------------------- Keuangan departemen ------------------------- */

    /** Data tabel departemen untuk Business Unit yang dipilih (?bu=ID). */
    private function departemenData(Request $request, $admin): array
    {
        $managed = $admin->managedWilayahIds();
        $buList = Wilayah::when($managed !== null, fn ($q) => $q->whereIn('id', $managed ?: [0]))
            ->orderBy('id')->get(['id', 'nama', 'kode', 'english_name']);

        $bu = $buList->firstWhere('id', (int) $request->query('bu'))
            ?? $buList->firstWhere('id', (int) config('sipekan.default_wilayah_id'))
            ?? $buList->first();

        // Hanya departemen yang sudah punya kepala departemen (yang bisa membuka Keuangan departemen)
        $departemen = $bu ? Departemen::with(['user:id,name', 'financeLocker:id,name'])
            ->where('wilayah_id', $bu->id)->whereNotNull('kepala_departemen')->where('kepala_departemen', '<>', '')
            ->orderBy('nama_departemen')->get() : collect();

        return [
            'deptBuList' => $buList,
            'deptBu' => $bu,
            'departemen' => $departemen,
            'deptBuLocked' => $bu ? FinanceLock::isLocked($bu->id) : false,
            'deptBudgetHidden' => $bu ? in_array((string) $bu->id, array_map('strval', config('sipekan.hidden_budget_wilayah_ids', [])), true) : false,
        ];
    }

    public function lockDepartemen(Request $request, Departemen $departemen)
    {
        $this->authorizeWilayah($departemen->wilayah_id);
        $this->setDeptLock(collect([$departemen]), true);
        $this->tracker->adminAction(Auth::user(), 'lock', 'menutup keuangan departemen ' . $departemen->nama_departemen . ' (' . $this->buCode($departemen->wilayah_id) . ')', $request);
        alert()->success('Akses ditutup', 'Kepala departemen ' . $departemen->nama_departemen . ' tidak bisa membuka Keuangan departemen lagi.');
        return $this->backToDept($departemen->wilayah_id);
    }

    public function unlockDepartemen(Request $request, Departemen $departemen)
    {
        $this->authorizeWilayah($departemen->wilayah_id);
        $this->setDeptLock(collect([$departemen]), false);
        $this->tracker->adminAction(Auth::user(), 'unlock', 'membuka kembali keuangan departemen ' . $departemen->nama_departemen . ' (' . $this->buCode($departemen->wilayah_id) . ')', $request);
        alert()->success('Akses dibuka', 'Keuangan departemen ' . $departemen->nama_departemen . ' bisa dibuka kembali.');
        return $this->backToDept($departemen->wilayah_id);
    }

    public function lockAllDepartemen(Request $request, Wilayah $wilayah)
    {
        $this->authorizeWilayah($wilayah->id);
        $request->validate(['konfirmasi' => ['accepted']], ['konfirmasi.accepted' => 'Centang konfirmasi terlebih dahulu.']);
        $depts = Departemen::where('wilayah_id', $wilayah->id)->get()->reject->isFinanceLockedDirectly();
        $this->setDeptLock($depts, true);
        $this->tracker->adminAction(Auth::user(), 'lock', 'menutup keuangan ' . $depts->count() . ' departemen di ' . $wilayah->nama . ' (' . $wilayah->short_code . ')', $request);
        alert()->success('Akses ditutup', $depts->count() . ' departemen di ' . $wilayah->nama . ' tidak bisa membuka Keuangan departemen lagi.');
        return $this->backToDept($wilayah->id);
    }

    public function unlockAllDepartemen(Request $request, Wilayah $wilayah)
    {
        $this->authorizeWilayah($wilayah->id);
        $depts = Departemen::where('wilayah_id', $wilayah->id)->get()->filter->isFinanceLockedDirectly();
        $this->setDeptLock($depts, false);
        $this->tracker->adminAction(Auth::user(), 'unlock', 'membuka kembali keuangan ' . $depts->count() . ' departemen di ' . $wilayah->nama . ' (' . $wilayah->short_code . ')', $request);
        alert()->success('Akses dibuka', 'Keuangan departemen di ' . $wilayah->nama . ' bisa dibuka kembali.');
        return $this->backToDept($wilayah->id);
    }

    private function setDeptLock($depts, bool $lock): void
    {
        foreach ($depts as $d) {
            $d->forceFill([
                'finance_locked_at' => $lock ? now() : null,
                'finance_locked_by' => $lock ? Auth::id() : null,
            ])->save();
        }
    }

    private function authorizeWilayah($wilayahId): void
    {
        abort_unless(Auth::user()->managesWilayah($wilayahId), 403, 'Wilayah ini di luar wewenang Anda.');
    }

    private function buCode($wilayahId): string
    {
        return optional(Wilayah::find($wilayahId))->short_code ?? '';
    }

    private function backToDept($wilayahId)
    {
        return redirect()->to(route('admin.finance-access.index', ['bu' => $wilayahId]) . '#keuangan-departemen');
    }

    public function unlock(Request $request, Wilayah $wilayah)
    {
        abort_unless(Auth::user()->managesWilayah($wilayah->id), 403, 'Wilayah ini di luar wewenang Anda.');
        FinanceLock::where('wilayah_id', $wilayah->id)->delete();
        FinanceLock::forgetCache();
        $this->tracker->adminAction(Auth::user(), 'unlock', 'membuka kembali laporan keuangan ' . $wilayah->nama . ' (' . $wilayah->short_code . ')', $request);
        alert()->success('Akses dibuka', 'Laporan keuangan ' . $wilayah->nama . ' bisa dibuka kembali.');
        return redirect()->route('admin.finance-access.index');
    }
}
