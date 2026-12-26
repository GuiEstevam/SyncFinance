/**
 * Utilitários de Formatação - GJ Finance Hub
 * 
 * Funções para formatação de valores monetários, datas e números
 * seguindo padrões brasileiros (pt-BR).
 */

/**
 * Formata valor monetário em Real (R$)
 * @param {number|string} amount - Valor a ser formatado
 * @returns {string} Valor formatado (ex: "R$ 1.234,56")
 */
export const formatCurrency = (amount) => {
    if (amount === null || amount === undefined || amount === '') {
        return 'R$ 0,00';
    }

    const numAmount = typeof amount === 'string' ? parseFloat(amount) : amount;

    if (isNaN(numAmount)) {
        return 'R$ 0,00';
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(numAmount);
};

/**
 * Formata valor monetário sem símbolo (apenas número)
 * @param {number|string} amount - Valor a ser formatado
 * @returns {string} Valor formatado (ex: "1.234,56")
 */
export const formatCurrencyNumber = (amount) => {
    if (amount === null || amount === undefined || amount === '') {
        return '0,00';
    }

    const numAmount = typeof amount === 'string' ? parseFloat(amount) : amount;

    if (isNaN(numAmount)) {
        return '0,00';
    }

    return new Intl.NumberFormat('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(numAmount);
};

/**
 * Extrai ano/mês/dia de uma data de calendário sem aplicar fuso horário.
 * Evita off-by-one quando o backend envia "Y-m-d" ou midnight UTC ("...T00:00:00.000000Z").
 * @param {string|Date} date
 * @returns {{ year: string, month: string, day: string }|null}
 */
const parseCalendarDateParts = (date) => {
    if (date instanceof Date) {
        if (isNaN(date.getTime())) {
            return null;
        }

        return {
            year: String(date.getFullYear()),
            month: String(date.getMonth() + 1).padStart(2, '0'),
            day: String(date.getDate()).padStart(2, '0'),
        };
    }

    if (typeof date !== 'string') {
        return null;
    }

    const match = date.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) {
        return null;
    }

    return {
        year: match[1],
        month: match[2],
        day: match[3],
    };
};

/**
 * Converte data de calendário em Date no fuso local (meia-noite local).
 * @param {string|Date} date
 * @returns {Date|null}
 */
export const parseCalendarDate = (date) => {
    const parts = parseCalendarDateParts(date);
    if (!parts) {
        return null;
    }

    return new Date(Number(parts.year), Number(parts.month) - 1, Number(parts.day));
};

/**
 * Formata data no formato DD/MM/YYYY (calendário, sem shift de timezone)
 * @param {string|Date} date - Data a ser formatada
 * @returns {string} Data formatada (ex: "15/03/2025")
 */
export const formatDate = (date) => {
    if (!date) {
        return '';
    }

    try {
        const parts = parseCalendarDateParts(date);
        if (parts) {
            return `${parts.day}/${parts.month}/${parts.year}`;
        }

        const dateObj = typeof date === 'string' ? new Date(date) : date;

        if (!(dateObj instanceof Date) || isNaN(dateObj.getTime())) {
            return '';
        }

        return dateObj.toLocaleDateString('pt-BR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        });
    } catch (error) {
        return '';
    }
};

/**
 * Retorna Y-m-d no fuso local do navegador (para inputs type="date").
 * @param {Date} [date]
 * @returns {string}
 */
export const toDateInputValue = (date = new Date()) => {
    const parts = parseCalendarDateParts(date);
    if (!parts) {
        return '';
    }

    return `${parts.year}-${parts.month}-${parts.day}`;
};

/**
 * Formata data e hora no formato DD/MM/YYYY HH:mm
 * @param {string|Date} date - Data a ser formatada
 * @returns {string} Data e hora formatada (ex: "15/03/2025 14:30")
 */
export const formatDateTime = (date) => {
    if (!date) {
        return '';
    }

    try {
        const dateObj = typeof date === 'string' ? new Date(date) : date;
        
        if (isNaN(dateObj.getTime())) {
            return '';
        }

        return dateObj.toLocaleString('pt-BR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch (error) {
        return '';
    }
};

/**
 * Formata número genérico
 * @param {number|string} number - Número a ser formatado
 * @param {number} decimals - Número de casas decimais (padrão: 0)
 * @returns {string} Número formatado (ex: "1.234,56")
 */
export const formatNumber = (number, decimals = 0) => {
    if (number === null || number === undefined || number === '') {
        return '0';
    }

    const numNumber = typeof number === 'string' ? parseFloat(number) : number;

    if (isNaN(numNumber)) {
        return '0';
    }

    return new Intl.NumberFormat('pt-BR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(numNumber);
};

/**
 * Formata porcentagem
 * @param {number|string} value - Valor a ser formatado (ex: 0.15 para 15%)
 * @param {number} decimals - Número de casas decimais (padrão: 2)
 * @returns {string} Porcentagem formatada (ex: "15,00%")
 */
export const formatPercentage = (value, decimals = 2) => {
    if (value === null || value === undefined || value === '') {
        return '0,00%';
    }

    const numValue = typeof value === 'string' ? parseFloat(value) : value;

    if (isNaN(numValue)) {
        return '0,00%';
    }

    // Converter para porcentagem (0.15 -> 15)
    const percentage = numValue * 100;

    return new Intl.NumberFormat('pt-BR', {
        style: 'percent',
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(numValue);
};
