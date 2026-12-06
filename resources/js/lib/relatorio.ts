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
