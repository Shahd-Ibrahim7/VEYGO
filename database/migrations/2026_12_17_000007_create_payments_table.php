<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $t->decimal('amount',10,2);
            $t->enum('method',['Card','Cash']);
            $t->enum('status',['paid','pending','refunded']);
            $t->date('payment_date');
            $t->index(['payment_date','status']);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('payments'); }
};
