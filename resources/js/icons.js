/**
 * Ícones do app: só os usados entram no app.js.
 * Ícone novo na tela, no seletor ou no seeder precisa entrar na lista abaixo.
 */
import { addIcons } from 'ionicons';
import {
    add,
    addCircleOutline,
    addOutline,
    airplaneOutline,
    alertCircleOutline,
    arrowDownCircle,
    arrowDownCircleOutline,
    arrowUpCircle,
    arrowUpCircleOutline,
    bagHandleOutline,
    barChartOutline,
    barbellOutline,
    bedOutline,
    bicycleOutline,
    bookOutline,
    bookmarkOutline,
    briefcaseOutline,
    bulbOutline,
    businessOutline,
    calculatorOutline,
    calendarOutline,
    callOutline,
    cameraOutline,
    carOutline,
    carSportOutline,
    cardOutline,
    cartOutline,
    cashOutline,
    chatbubbleEllipsesOutline,
    chatbubblesOutline,
    checkmarkCircle,
    checkmarkCircleOutline,
    checkmarkOutline,
    chevronBackOutline,
    chevronDownOutline,
    chevronForwardOutline,
    chevronUpOutline,
    close,
    closeCircleOutline,
    closeOutline,
    colorPaletteOutline,
    constructOutline,
    contrast,
    contrastOutline,
    createOutline,
    desktopOutline,
    documentTextOutline,
    ellipsisHorizontalCircleOutline,
    eyeOutline,
    filmOutline,
    fitnessOutline,
    flag,
    flagOutline,
    flameOutline,
    flashOutline,
    flower,
    flowerOutline,
    gameControllerOutline,
    giftOutline,
    globeOutline,
    heartOutline,
    helpCircleOutline,
    homeOutline,
    informationCircleOutline,
    keyOutline,
    laptopOutline,
    layersOutline,
    libraryOutline,
    listOutline,
    logOutOutline,
    medicalOutline,
    menuOutline,
    moonOutline,
    musicalNotesOutline,
    notificationsOutline,
    pauseCircleOutline,
    pauseOutline,
    pawOutline,
    pencil,
    pencilOutline,
    peopleOutline,
    personOutline,
    phonePortraitOutline,
    pizzaOutline,
    playCircleOutline,
    playOutline,
    pricetagOutline,
    pricetagsOutline,
    receiptOutline,
    restaurantOutline,
    schoolOutline,
    settingsOutline,
    shieldCheckmarkOutline,
    shieldOutline,
    shirtOutline,
    sparklesOutline,
    sunnyOutline,
    swapHorizontalOutline,
    swapVerticalOutline,
    syncOutline,
    ticketOutline,
    timeOutline,
    trash,
    trashOutline,
    trendingDownOutline,
    trendingUpOutline,
    trophyOutline,
    walletOutline,
    warning,
    warningOutline,
    water,
    waterOutline,
    wineOutline,
} from 'ionicons/icons';
// Só o endereço: o conjunto completo vira um arquivo do build, baixado apenas quando preciso
import fullSetUrl from 'ionicons/icons?url';
import { shallowReactive } from 'vue';
import { outlineIconName } from './utils/iconHelper';

const icons = {
    add,
    addCircleOutline,
    addOutline,
    airplaneOutline,
    alertCircleOutline,
    arrowDownCircle,
    arrowDownCircleOutline,
    arrowUpCircle,
    arrowUpCircleOutline,
    bagHandleOutline,
    barChartOutline,
    barbellOutline,
    bedOutline,
    bicycleOutline,
    bookOutline,
    bookmarkOutline,
    briefcaseOutline,
    bulbOutline,
    businessOutline,
    calculatorOutline,
    calendarOutline,
    callOutline,
    cameraOutline,
    carOutline,
    carSportOutline,
    cardOutline,
    cartOutline,
    cashOutline,
    chatbubbleEllipsesOutline,
    chatbubblesOutline,
    checkmarkCircle,
    checkmarkCircleOutline,
    checkmarkOutline,
    chevronBackOutline,
    chevronDownOutline,
    chevronForwardOutline,
    chevronUpOutline,
    close,
    closeCircleOutline,
    closeOutline,
    colorPaletteOutline,
    constructOutline,
    contrast,
    contrastOutline,
    createOutline,
    desktopOutline,
    documentTextOutline,
    ellipsisHorizontalCircleOutline,
    eyeOutline,
    filmOutline,
    fitnessOutline,
    flag,
    flagOutline,
    flameOutline,
    flashOutline,
    flower,
    flowerOutline,
    gameControllerOutline,
    giftOutline,
    globeOutline,
    heartOutline,
    helpCircleOutline,
    homeOutline,
    informationCircleOutline,
    keyOutline,
    laptopOutline,
    layersOutline,
    libraryOutline,
    listOutline,
    logOutOutline,
    medicalOutline,
    menuOutline,
    moonOutline,
    musicalNotesOutline,
    notificationsOutline,
    pauseCircleOutline,
    pauseOutline,
    pawOutline,
    pencil,
    pencilOutline,
    peopleOutline,
    personOutline,
    phonePortraitOutline,
    pizzaOutline,
    playCircleOutline,
    playOutline,
    pricetagOutline,
    pricetagsOutline,
    receiptOutline,
    restaurantOutline,
    schoolOutline,
    settingsOutline,
    shieldCheckmarkOutline,
    shieldOutline,
    shirtOutline,
    sparklesOutline,
    sunnyOutline,
    swapHorizontalOutline,
    swapVerticalOutline,
    syncOutline,
    ticketOutline,
    timeOutline,
    trash,
    trashOutline,
    trendingDownOutline,
    trendingUpOutline,
    trophyOutline,
    walletOutline,
    warning,
    warningOutline,
    water,
    waterOutline,
    wineOutline,
};

addIcons(icons);
// Nomes que não existem no Ionicons, mas já estão gravados em metas
addIcons({ target: flag, 'target-outline': flagOutline });

const toCamelCase = (name) => name.replace(/-([a-z0-9])/g, (_, char) => char.toUpperCase());

// Reativos: a tela redesenha quando o pacote sob demanda responde
const available = shallowReactive(new Set(['target-outline']));
const unavailable = shallowReactive(new Set());
/** Nome => hora da última falha de download */
const failures = shallowReactive(new Map());
const RETRY_AFTER_MS = 30000;
Object.keys(icons).forEach((key) => available.add(key.replace(/[A-Z]/g, (char) => '-' + char.toLowerCase())));

// Lido como texto, e não com import(): o Vite::prefetch do Laravel baixaria o pedaço em toda visita
let fullSet = null;

async function fetchFullSet() {
    const response = await fetch(fullSetUrl);
    const source = response.ok ? await response.text() : '';
    const entries = [...source.matchAll(/export const (\w+) = "data:image\/svg\+xml;utf8,([^"\\]*)"/g)];
    if (!entries.length) throw new Error('Conjunto de ícones indisponível');
    return new Map(entries.map(([, key, svg]) => [key, svg]));
}

function loadFullSet() {
    fullSet ??= fetchFullSet().catch((error) => {
        fullSet = null; // permite nova tentativa
        throw error;
    });
    return fullSet;
}

async function loadIcon(name) {
    try {
        const svg = (await loadFullSet()).get(toCamelCase(name));
        if (!svg) return unavailable.add(name);
        // Sem ";utf8," o ion-icon trata como conteúdo baixado e valida o SVG antes de inserir
        addIcons({ [name]: 'data:image/svg+xml,' + encodeURIComponent(svg) });
        available.add(name);
        failures.delete(name);
    } catch {
        failures.set(name, Date.now());
    }
}

/**
 * Nome a usar no <ion-icon> para um ícone gravado no banco (categoria ou meta).
 * Nunca devolve um nome não registrado: o ion-icon tentaria baixar um SVG que não existe.
 * @param {string|null|undefined} value - Valor gravado
 * @param {string} fallback - Ícone padrão para valor vazio, inválido ou inexistente
 * @returns {string|undefined} undefined só enquanto o ícone é carregado
 */
export function storedIconName(value, fallback) {
    const name = outlineIconName(value)?.toLowerCase();
    if (!name || unavailable.has(name)) return fallback;
    if (available.has(name)) return name;
    const failedAt = failures.get(name);
    if (failedAt === undefined) {
        loadIcon(name);
        return undefined;
    }
    // Depois de uma falha fica o padrão; tenta de novo quando a tela redesenhar mais tarde
    if (Date.now() - failedAt > RETRY_AFTER_MS) loadIcon(name);
    return fallback;
}
