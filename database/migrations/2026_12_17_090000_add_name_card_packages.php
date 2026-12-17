<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_templates', function (Blueprint $table) {
            $table->string('tier', 20)->default('full')->index(); // free | premium | full
        });
        DB::table('card_templates')->where('is_premium', false)->update(['tier' => 'free']);
        DB::table('card_templates')->where('is_premium', true)->update(['tier' => 'premium']);
        Schema::table('card_templates', function (Blueprint $table) {
            $table->dropColumn(['is_premium', 'price']);
        });

        // Paket yang dimiliki perusahaan. Tidak ada baris = Gratis.
        Schema::create('card_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();
            $table->string('package', 20); // premium | full
            $table->timestamp('expires_at')->nullable(); // NULL = selamanya
            $table->string('reference', 100)->nullable(); // mis. nomor pembayaran
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_packages');
        Schema::table('card_templates', function (Blueprint $table) {
            $table->boolean('is_premium')->default(false);
            $table->unsignedBigInteger('price')->default(0);
        });
        DB::table('card_templates')->where('tier', '!=', 'free')->update(['is_premium' => true]);
        Schema::table('card_templates', function (Blueprint $table) {
            $table->dropIndex(['tier']);
        });
        Schema::table('card_templates', function (Blueprint $table) {
            $table->dropColumn('tier');
        });
    }
};
