<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Defaults keep every existing record active. Nothing is deleted or rewritten.
return new class extends Migration {
    public function up(): void {
        foreach (['offices','customers','employees','cars'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->boolean('is_active')->default(true));
        }
        Schema::table('reservations', fn (Blueprint $t) => $t->foreignId('actual_return_office_id')->nullable()->constrained('offices')->nullOnDelete());
    }
    public function down(): void {
        Schema::table('reservations', fn (Blueprint $t) => $t->dropConstrainedForeignId('actual_return_office_id'));
        foreach (['offices','customers','employees','cars'] as $table) Schema::table($table, fn (Blueprint $t) => $t->dropColumn('is_active'));
    }
};
