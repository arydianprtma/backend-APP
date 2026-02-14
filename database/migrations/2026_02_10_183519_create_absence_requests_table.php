<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('absence_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date'); // Tanggal tidak masuk
            $table->enum('type', ['permission', 'sick']); // Jenis: izin atau sakit
            $table->text('reason'); // Alasan
            $table->string('attachment')->nullable(); // Foto surat keterangan
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_note')->nullable(); // Catatan dari admin/guru
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // User yang approve
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absence_requests');
    }
};
