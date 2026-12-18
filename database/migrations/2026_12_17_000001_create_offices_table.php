<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('offices', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('city');
            $t->string('country');
            $t->string('address');
            $t->string('phone',30);
            $t->string('email')->unique();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('offices'); }
};
