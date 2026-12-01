<?php

namespace App\Http\Middleware;

use App\Models\Departemen;
use App\Models\FinanceLock;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Tolak halaman laporan keuangan jika Business Unit pengguna sudah ditutup
 * (Admin > Akses keuangan). Admin tidak terpengaruh.
 *
 * finance.open:departemen -> halaman Keuangan departemen: juga ditolak jika
 * departemen yang dipimpin pengguna ditutup, atau Business Unit departemen itu ditutup.
 */
class EnsureFinanceOpen
{
    public function handle(Request $request, Closure $next, ?string $scope = null)
    {
        $user = Auth::user();
        if (FinanceLock::lockedFor($user)) {
            return redirect()->route('finance.closed');
        }

        if ($scope === 'departemen' && $user && $user->type !== 'admin') {
            $dept = Departemen::where('kepala_departemen', $user->id)->first();
            if ($dept && $dept->isFinanceLocked()) {
                return redirect()->route('finance.closed');
            }
        }

        return $next($request);
    }
}
