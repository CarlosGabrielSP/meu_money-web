export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';
export type Paleta =
    | 'prata'
    | 'vermelho'
    | 'azul'
    | 'turquesa'
    | 'dourado'
    | 'roxo'
    | 'azul-mar'
    | 'marinho'
    | 'marinho-escuro'
    | 'marrom'
    | 'marrom-escuro'
    | 'limao'
    | 'folha'
    | 'verde'
    | 'preto'
    | 'preto-profundo';
export type OpcaoPaleta = { valor: Paleta; nome: string };

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};
