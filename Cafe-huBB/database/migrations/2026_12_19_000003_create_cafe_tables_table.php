<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->string('table_code', 20)->unique();
            $table->unsignedSmallInteger('capacity');
            $table->unsignedTinyInteger('pos_x')->default(50); // persen 8-92
            $table->unsignedTinyInteger('pos_y')->default(50); // persen 12-88
            $table->string('shape', 10)->default('rect');      // round, rect, vip
            $table->unsignedInteger('reservation_fee')->default(0);
            $table->string('status', 20)->default('Tersedia'); // Tersedia, Tereservasi, Terisi, Nonaktif
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_tables');
    }
};
