<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('car_id')->constrained()->restrictOnDelete();
            $t->foreignId('pickup_office_id')->constrained('offices')->restrictOnDelete();
            $t->foreignId('return_office_id')->constrained('offices')->restrictOnDelete();
            $t->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $t->date('start_date')->index();
            $t->date('end_date');
            $t->decimal('daily_rate',8,2);
            $t->decimal('total_amount',10,2);
            $t->enum('status',['reserved','approved','picked up','returned','cancelled'])->index();
            $t->date('picked_up_on')->nullable();
            $t->date('returned_on')->nullable();
            $t->unsignedInteger('odometer_out')->nullable();
            $t->unsignedInteger('odometer_in')->nullable();
            $t->string('notes',500)->nullable();
            $t->index(['car_id','start_date','end_date']);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('reservations'); }
};
