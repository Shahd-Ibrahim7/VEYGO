<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Adds times and the "rejected" status. Existing rows are kept unchanged.
return new class extends Migration {
    public function up(): void {
        Schema::table('reservations', function (Blueprint $t) {
            $t->time('pickup_time')->nullable()->after('end_date');
            $t->time('return_time')->nullable()->after('pickup_time');
            $t->enum('status', ['reserved','approved','picked up','returned','cancelled','rejected'])->change();
        });
    }
    public function down(): void {
        DB::table('reservations')->where('status','rejected')->update(['status'=>'cancelled']);
        Schema::table('reservations', function (Blueprint $t) {
            $t->enum('status', ['reserved','approved','picked up','returned','cancelled'])->change();
            $t->dropColumn(['pickup_time','return_time']);
        });
    }
};
