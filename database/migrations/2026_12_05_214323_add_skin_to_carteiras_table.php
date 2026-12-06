<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Card skin of the wallet, plain for the existing ones (RN-398, DEC-126).
     */
    public function up(): void
    {
        Schema::table('carteiras', function (Blueprint $table) {
            $table->string('skin', 20)->default('simples')->after('icone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carteiras', function (Blueprint $table) {
            $table->dropColumn('skin');
        });
    }
};
