<?php

namespace App\Enums;

/**
 * Color palette chosen in the account (RN-151, RN-152, RN-457). Each palette comes from two seed
 * colors of the "Elegant" set (DEC-133); Prata is the default.
 */
enum Paleta: string
{
    case Prata = 'prata';
    case Vermelho = 'vermelho';
    case Azul = 'azul';
    case Turquesa = 'turquesa';
    case Dourado = 'dourado';
    case Roxo = 'roxo';
    case AzulMar = 'azul-mar';
    case Marinho = 'marinho';
    case MarinhoEscuro = 'marinho-escuro';
    case Marrom = 'marrom';
    case MarromEscuro = 'marrom-escuro';
    case Limao = 'limao';
    case Folha = 'folha';
    case Verde = 'verde';
    case Preto = 'preto';
    case PretoProfundo = 'preto-profundo';

    /**
     * Name shown in Aparência.
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Prata => 'Prata',
            self::Vermelho => 'Vermelho',
            self::Azul => 'Azul',
            self::Turquesa => 'Turquesa',
            self::Dourado => 'Dourado',
            self::Roxo => 'Roxo',
            self::AzulMar => 'Azul-mar',
            self::Marinho => 'Marinho',
            self::MarinhoEscuro => 'Marinho escuro',
            self::Marrom => 'Marrom',
            self::MarromEscuro => 'Marrom escuro',
            self::Limao => 'Limão',
            self::Folha => 'Folha',
            self::Verde => 'Verde',
            self::Preto => 'Preto',
            self::PretoProfundo => 'Preto profundo',
        };
    }

    /**
     * Main background of the palette, used as the browser bar color (DEC-059).
     * Must match `--theme-color` in resources/css/app.css.
     *
     * @return array{claro: string, escuro: string}
     */
    public function fundo(): array
    {
        return match ($this) {
            self::Prata => ['claro' => '#f7f7f7', 'escuro' => '#0e0e0e'],
            self::Vermelho => ['claro' => '#fff4f3', 'escuro' => '#140c0b'],
            self::Azul => ['claro' => '#f1f8fd', 'escuro' => '#090f13'],
            self::Turquesa => ['claro' => '#eff9fa', 'escuro' => '#071011'],
            self::Dourado => ['claro' => '#fcf6ee', 'escuro' => '#120d07'],
            self::Roxo => ['claro' => '#faf5fd', 'escuro' => '#110c13'],
            self::AzulMar => ['claro' => '#eff8fe', 'escuro' => '#080f14'],
            self::Marinho => ['claro' => '#f1f8ff', 'escuro' => '#0a0f15'],
            self::MarinhoEscuro => ['claro' => '#f2f7fd', 'escuro' => '#0b0f14'],
            self::Marrom => ['claro' => '#fbf5f1', 'escuro' => '#120d0a'],
            self::MarromEscuro => ['claro' => '#fdf5f0', 'escuro' => '#130d09'],
            self::Limao => ['claro' => '#faf7ee', 'escuro' => '#110e07'],
            self::Folha => ['claro' => '#f6f8ef', 'escuro' => '#0e0f08'],
            self::Verde => ['claro' => '#f3f9f1', 'escuro' => '#0b100a'],
            self::Preto => ['claro' => '#f7f7f7', 'escuro' => '#0e0e0e'],
            self::PretoProfundo => ['claro' => '#f7f7f7', 'escuro' => '#040404'],
        };
    }
}
