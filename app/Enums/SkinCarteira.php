<?php

namespace App\Enums;

/**
 * Card skin: a pattern over the wallet color on the Início and Simulador card (RN-398, DEC-126).
 */
enum SkinCarteira: string
{
    case Simples = 'simples';
    case Faixas = 'faixas';
    case Linhas = 'linhas';
    case Pontos = 'pontos';
    case Circulos = 'circulos';
    case Textura = 'textura';
}
