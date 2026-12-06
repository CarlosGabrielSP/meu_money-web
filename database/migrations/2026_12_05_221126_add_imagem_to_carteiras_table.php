<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Background image of the card and how it sits on it, the dark veil by default (RN-399, DEC-127).
     */
    public function up(): void
    {
        Schema::table('carteiras', function (Blueprint $table) {
            $table->string('imagem_caminho')->nullable()->after('skin');
            $table->string('imagem_modo', 10)->default('veu')->after('imagem_caminho');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carteiras', function (Blueprint $table) {
            $table->dropColumn(['imagem_caminho', 'imagem_modo']);
        });
    }
};
