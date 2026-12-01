<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Departemen extends Model
{
    use HasFactory;
    protected $table = 'departemen';

    protected $fillable = [
        'nama_departemen',
        'kepala_departemen',
        'wilayah_id',
        'department_code',
'travel_expense_code',
'travel_special_code',
'strategic_plan_code',
'office_expense_code',
    ];

    /** Hanya departemen yang anggarannya boleh ditampilkan (lihat config/sipekan.php). */
    public function scopeBudgetVisible($query)
    {
        return $query->whereNotIn('wilayah_id', array_map('strval', config('sipekan.hidden_budget_wilayah_ids', [])));
    }

    /* -------- Akses Keuangan departemen (Admin > Akses keuangan) -------- */

    /** Ditutup khusus untuk departemen ini (tanpa ikut Business Unit). */
    public function isFinanceLockedDirectly(): bool
    {
        return !empty($this->attributes['finance_locked_at'] ?? null);
    }

    /** Ditutup jika departemen ini ditutup, atau Business Unit-nya ditutup. */
    public function isFinanceLocked(): bool
    {
        return $this->isFinanceLockedDirectly() || FinanceLock::isLocked($this->wilayah_id);
    }

    public function financeLocker()
    {
        return $this->belongsTo(User::class, 'finance_locked_by', 'id');
    }

    public function getFinanceLockedAtAttribute($value)
    {
        return $value ? \Illuminate\Support\Carbon::parse($value) : null;
    }

    /** Batasi ke wilayah yang dikelola admin (admin wilayah); admin utama tanpa batas. */
    public function scopeWithinAdminScope($query, User $admin)
    {
        $ids = $admin->managedWilayahIds();
        return $ids === null ? $query : $query->whereIn('wilayah_id', $ids ?: [0]);
    }

    public function isBudgetVisible(): bool
    {
        return !in_array((string) $this->wilayah_id, array_map('strval', config('sipekan.hidden_budget_wilayah_ids', [])), true);
    }

    public function wilayah(){
        return $this->belongsTo(Wilayah::class, 'wilayah_id', 'id');
    }

    public function user(){
        return $this->belongsTo(User::class, 'kepala_departemen', 'id');
    }
}
