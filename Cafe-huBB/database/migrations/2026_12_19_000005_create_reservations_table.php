<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('table_id')->constrained('cafe_tables')->restrictOnDelete();
            $table->date('visit_date');
            $table->time('visit_time');
            $table->unsignedSmallInteger('guests');
            $table->unsignedInteger('reservation_fee')->default(0);
            $table->unsignedInteger('menu_subtotal')->default(0);
            $table->unsignedInteger('total_amount')->default(0);
            // Menunggu Konfirmasi, Dikonfirmasi, Tereservasi, Terisi, Selesai, Dibatalkan, Ditolak
            $table->string('status', 30)->default('Menunggu Konfirmasi');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['table_id', 'visit_date', 'visit_time']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
