<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('office_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone',30);
            $t->string('password');
            $t->enum('role',['admin','manager','agent'])->index();
            $t->date('hired_on');
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('employees'); }
};
