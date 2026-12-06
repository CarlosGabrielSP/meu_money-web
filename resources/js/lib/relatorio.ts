const formatadorPercentual = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});

/**
 * Percentage with one decimal place ("74,0%"), or "—" when there is none (RN-180).
 */
export function formatarPercentual(valor: number | null): string {
    return valor === null ? '—' : `${formatadorPercentual.format(valor)}%`;
}

/**
 * Change against the previous period with its sign ("+150,0%", "−12,5%"), or "—" (RN-180).
 */
export function formatarVariacao(valor: number | null): string {
    if (valor === null) {
        return '—';
    }

    const sinal = valor > 0 ? '+' : valor < 0 ? '−' : '';

    return `${sinal}${formatadorPercentual.format(Math.abs(valor))}%`;
}
