<?php

namespace App\Concerns;

use Carbon\CarbonImmutable;

/**
 * Month of a screen from the "mes" query string, shared by Início and the Simulador (CA-080.5, RN-345).
 */
trait EscolheMes
{
    /**
     * First day of the month in the URL, or of the current month when missing or invalid (CA-080.5).
     */
    public function mes(): CarbonImmutable
    {
        if ($this->mesInformado()) {
            return CarbonImmutable::createFromFormat('!Y-m', (string) $this->query('mes')) ?: CarbonImmutable::today()->startOfMonth();
        }

        return CarbonImmutable::today()->startOfMonth();
    }

    /**
     * Whether the URL has a valid month; a card opens on the month of its open invoice without one
     * (RN-223, R3).
     */
    public function mesInformado(): bool
    {
        $mes = $this->query('mes');

        return is_string($mes) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) === 1;
    }
}
