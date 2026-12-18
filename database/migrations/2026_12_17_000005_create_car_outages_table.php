<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('car_outages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('car_id')->constrained()->cascadeOnDelete();
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->string('reason');
            $t->index(['car_id','starts_on']);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('car_outages'); }
};
