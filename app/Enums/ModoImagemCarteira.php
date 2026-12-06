<?php

namespace App\Enums;

/**
 * How the background image sits on the card: under a dark veil, or in gray over the wallet
 * gradient (RN-399, DEC-127).
 */
enum ModoImagemCarteira: string
{
    case Veu = 'veu';
    case Cor = 'cor';
}
