<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// company_id dan employee_id sengaja tanpa foreign key, karena nama tabel
// di program utama bisa berbeda. Tabel lama tidak diubah sama sekali.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 100);
            $table->json('design');
            $table->boolean('is_premium')->default(false);
            $table->unsignedBigInteger('price')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // Template premium yang sudah dibeli. Sekali beli, berlaku selamanya.
        Schema::create('card_template_unlocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('card_template_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 100)->nullable(); // mis. nomor pembayaran
            $table->timestamps();

            $table->unique(['company_id', 'card_template_id']);
        });

        // Desain milik perusahaan (salinan template yang sudah diubah).
        Schema::create('card_designs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->foreignId('card_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->json('design');
            $table->timestamps();
        });

        // Kode QR karyawan.
        Schema::create('employee_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id');
            $table->char('token', 16)->unique();
            // Berisi 1 selama aktif, NULL setelah dicabut. Karena NULL tidak dianggap
            // sama oleh unique, satu karyawan hanya bisa punya satu kartu aktif.
            $table->unsignedTinyInteger('active')->nullable()->default(1);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_cards');
        Schema::dropIfExists('card_designs');
        Schema::dropIfExists('card_template_unlocks');
        Schema::dropIfExists('card_templates');
    }
};
