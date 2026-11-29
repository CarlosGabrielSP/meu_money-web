<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Quick entries pinned by the user, one type each, in the user's order (RN-360, DEC-120). Global
     * categories are shared, so the choice lives here and not on the category; a deleted category
     * leaves the pinned list.
     */
    public function up(): void
    {
        Schema::create('atalhos_lancamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categoria_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->unsignedTinyInteger('ordem');
            $table->timestamps();

            $table->unique(['user_id', 'categoria_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('atalhos_lancamento');
    }
};
