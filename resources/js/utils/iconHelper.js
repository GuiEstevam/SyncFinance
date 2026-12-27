/**
 * Helper para ícones - GJ Finance Hub
 * Normalização de nomes para ion-icon.
 */

/**
 * Normaliza o ícone de categoria ou meta para o componente ion-icon, sempre na versão de linha.
 * Aceita "airplane", "ion-airplane", "ion-airplane-outline" e retorna nome no padrão Ionicons (ex: "airplane-outline").
 * Emoji ou texto inválido (dados antigos) retorna null: quem chama usa o ícone padrão, nunca o texto.
 * @param {string|null|undefined} icon - Valor do campo icon (ex: "airplane", "ion-bookmark-outline")
 * @returns {string|null} Nome para usar em <ion-icon :name="..."> ou null
 */
export function outlineIconName(icon) {
    if (!icon || typeof icon !== 'string') return null;
    const trimmed = icon.trim();
    if (!trimmed) return null;
    if (!/^[a-zA-Z0-9-]+$/.test(trimmed)) return null;
    let name = trimmed.startsWith('ion-') ? trimmed.slice(4) : trimmed;
    const hasVariant = /-(outline|sharp|fill)$/.test(name);
    if (!hasVariant) name = name + '-outline';
    return name;
}
