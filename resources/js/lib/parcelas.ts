/**
 * Whether an installment label ("3/3") is the last installment of a fixed series (RN-393).
 * Recurring series send only the number ("5"), so they never match.
 */
export function isUltimaParcela(parcela: string | null | undefined): boolean {
    const partes = parcela?.split('/');

    return partes?.length === 2 && partes[0] === partes[1];
}
