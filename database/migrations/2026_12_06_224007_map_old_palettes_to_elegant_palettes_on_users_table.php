<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Old palette => closest "Elegant" palette (RN-457 item 4).
     *
     * @var array<string, string>
     */
    private array $mapa = [
        'neutro' => 'prata',
        'esmeralda' => 'verde',
        'ardosia' => 'azul',
        'obsidiana' => 'roxo',
        'areia' => 'marrom',
        'grafite' => 'preto',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('paleta')->default('prata')->change();
        });

        foreach ($this->mapa as $antiga => $nova) {
            DB::table('users')->where('paleta', $antiga)->update(['paleta' => $nova]);
        }
    }

    /**
     * Reverse the migrations. Palettes without an old match go back to Neutro, so rolling back and
     * migrating again loses those choices (they end up on Prata): the old palettes no longer exist.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('paleta')->default('neutro')->change();
        });

        foreach (array_flip($this->mapa) as $nova => $antiga) {
            DB::table('users')->where('paleta', $nova)->update(['paleta' => $antiga]);
        }

        DB::table('users')->whereNotIn('paleta', array_keys($this->mapa))->update(['paleta' => 'neutro']);
    }
};
