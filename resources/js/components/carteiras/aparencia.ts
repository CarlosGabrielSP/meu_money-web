import type { LucideIcon } from '@lucide/vue';
import {
    Baby,
    Banknote,
    Briefcase,
    Building2,
    Car,
    Coins,
    CreditCard,
    Gamepad2,
    Gift,
    GraduationCap,
    Heart,
    House,
    Landmark,
    PawPrint,
    PiggyBank,
    Plane,
    ShoppingCart,
    Smartphone,
    Utensils,
    Wallet,
} from '@lucide/vue';

/** Wallet icons (RN-009); keys match App\Enums\IconeCarteira. */
export const iconesCarteira: Record<string, LucideIcon> = {
    wallet: Wallet,
    landmark: Landmark,
    'credit-card': CreditCard,
    'piggy-bank': PiggyBank,
    banknote: Banknote,
    coins: Coins,
    'building-2': Building2,
    house: House,
    car: Car,
    briefcase: Briefcase,
    'graduation-cap': GraduationCap,
    heart: Heart,
    plane: Plane,
    'shopping-cart': ShoppingCart,
    utensils: Utensils,
    gift: Gift,
    smartphone: Smartphone,
    'gamepad-2': Gamepad2,
    baby: Baby,
    'paw-print': PawPrint,
};

/** Wallet colors (RN-009); keys match App\Enums\CorCarteira. Full class names keep Tailwind able to see them. */
export const coresCarteira: Record<string, string> = {
    slate: 'bg-slate-500',
    red: 'bg-red-500',
    orange: 'bg-orange-500',
    amber: 'bg-amber-500',
    green: 'bg-green-500',
    emerald: 'bg-emerald-500',
    teal: 'bg-teal-500',
    cyan: 'bg-cyan-500',
    blue: 'bg-blue-500',
    indigo: 'bg-indigo-500',
    violet: 'bg-violet-500',
    pink: 'bg-pink-500',
};

/** Class that sets the wallet tones used by app.css; an unknown color falls back to blue. */
function classeCor(cor: string): string {
    return `cor-carteira-${cor in coresCarteira ? cor : 'blue'}`;
}

/** Classes of a card in the wallet color, as a gradient (RN-397); defined in app.css. */
export function classesFundoCarteira(cor: string | null | undefined): string[] {
    return cor ? ['fundo-carteira', classeCor(cor)] : [];
}

/** Classes of a wallet chip that is not the shown wallet: light tint (RN-397); defined in app.css. */
export function classesChipClaro(cor: string): string[] {
    return ['chip-claro', classeCor(cor)];
}

/** Card skin names (RN-398); keys match App\Enums\SkinCarteira and the CSS classes skin-*. */
export const nomesSkin: Record<string, string> = {
    simples: 'Simples',
    faixas: 'Faixas',
    linhas: 'Linhas',
    pontos: 'Pontos',
    circulos: 'Círculos',
    textura: 'Textura',
};

/** Class of a card skin; the plain one has none (RN-398). */
export function classeSkin(skin: string | null | undefined): string[] {
    return skin && skin !== 'simples' && skin in nomesSkin
        ? ['com-skin', `skin-${skin}`]
        : [];
}

/** How the background image sits on the card (RN-399); keys match App\Enums\ModoImagemCarteira. */
export type ModoImagem = 'veu' | 'cor';

/** Classes and style of a card with a background image, which takes the place of the skin (RN-399). */
export function fundoComImagem(
    imagem: string | null | undefined,
    modo: ModoImagem,
): { classes: string[]; estilo: Record<string, string> } {
    if (!imagem) {
        return { classes: [], estilo: {} };
    }

    return {
        classes: ['com-imagem', `imagem-${modo}`],
        estilo: { '--imagem-card': `url("${imagem}")` },
    };
}

/**
 * Classes and style of a card: the wallet color as a gradient (RN-397), with the background image
 * when there is one (RN-399), else the skin (RN-398). Without a color, the card keeps the palette.
 */
export function fundoDoCard(aparencia: {
    cor?: string | null;
    skin?: string | null;
    imagem?: string | null;
    modo?: ModoImagem | null;
}): { classes: string[]; estilo: Record<string, string> } {
    if (!aparencia.cor) {
        return { classes: [], estilo: {} };
    }

    const imagem = fundoComImagem(aparencia.imagem, aparencia.modo ?? 'veu');

    return {
        classes: [
            ...classesFundoCarteira(aparencia.cor),
            ...(aparencia.imagem ? imagem.classes : classeSkin(aparencia.skin)),
        ],
        estilo: imagem.estilo,
    };
}
