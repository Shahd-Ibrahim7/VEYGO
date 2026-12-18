<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Only nullable columns are added, so existing rows are unaffected.
return new class extends Migration {
    public function up(): void {
        Schema::table('reservations', function (Blueprint $t) {
            $t->dateTime('picked_up_at')->nullable();
            $t->dateTime('returned_at')->nullable();
            $t->foreignId('pickup_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->foreignId('return_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->enum('return_condition', ['Excellent','Good','Fair','Damaged'])->nullable();
            $t->string('pickup_notes', 500)->nullable();
            $t->string('return_notes', 500)->nullable();
        });
    }
    public function down(): void {
        Schema::table('reservations', function (Blueprint $t) {
            $t->dropConstrainedForeignId('pickup_employee_id');
            $t->dropConstrainedForeignId('return_employee_id');
            $t->dropColumn(['picked_up_at','returned_at','return_condition','pickup_notes','return_notes']);
        });
    }
};
