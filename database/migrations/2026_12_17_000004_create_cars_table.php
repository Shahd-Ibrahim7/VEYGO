<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('cars', function (Blueprint $t) {
            $t->id();
            $t->foreignId('office_id')->constrained()->restrictOnDelete();
            $t->string('brand');
            $t->string('model');
            $t->unsignedSmallInteger('year');
            $t->string('plate',20)->unique();
            $t->enum('type',['Sedan','SUV','Coupe'])->index();
            $t->enum('transmission',['Automatic','Manual']);
            $t->enum('fuel',['Petrol','Diesel','Hybrid','Electric']);
            $t->unsignedTinyInteger('seats');
            $t->decimal('price_per_day',8,2);
            $t->enum('status',['active','rented','out of service'])->index();
            $t->string('image')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('cars'); }
};
