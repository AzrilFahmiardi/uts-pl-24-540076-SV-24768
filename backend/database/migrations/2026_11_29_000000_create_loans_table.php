<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('borrower_nim', 30)->index();
            $table->string('borrower_name');
            $table->unsignedInteger('quantity');
            $table->timestamp('borrowed_at')->useCurrent();
            $table->timestamp('returned_at')->nullable();
            // Bernilai 1 selama belum kembali, NULL setelah kembali. NULL tidak bentrok
            // di unique index, jadi hanya pinjaman aktif yang tidak boleh kembar.
            $table->unsignedTinyInteger('active_marker')->nullable()
                ->virtualAs('case when returned_at is null then 1 end');
            $table->timestamps();

            $table->unique(['equipment_id', 'borrower_nim', 'active_marker'], 'loans_one_active_per_equipment');
        });

        // SQLite (dipakai saat tes) tidak bisa menambah CHECK lewat ALTER TABLE.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_quantity_positive CHECK (quantity >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
