<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tutup akses Keuangan departemen per departemen (Admin > Akses keuangan).
 * Kosong = terbuka, seperti sebelumnya.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('departemen', function (Blueprint $table) {
            $table->dateTime('finance_locked_at')->nullable();
            $table->unsignedBigInteger('finance_locked_by')->nullable();
        });
    }

    public function down()
    {
        Schema::table('departemen', function (Blueprint $table) {
            $table->dropColumn(['finance_locked_at', 'finance_locked_by']);
        });
    }
};
