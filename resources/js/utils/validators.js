/**
 * Utilitários de Validação Frontend - GJ Finance Hub
 * 
 * Funções de validação para melhorar UX.
 * IMPORTANTE: Validação frontend é apenas para UX, não segurança.
 * SEMPRE validar no backend também.
 */

/**
 * Valida se string não está vazia
 * @param {string} value - Valor a validar
 * @param {string} fieldName - Nome do campo para mensagem de erro
 * @returns {object|null} Objeto com erro ou null se válido
 */
export const validateRequired = (value, fieldName = 'Campo') => {
    if (!value || (typeof value === 'string' && !value.trim())) {
        return {
            field: fieldName.toLowerCase(),
            message: `${fieldName} é obrigatório`,
        };
    }
    return null;
};

/**
 * Valida email
 * @param {string} email - Email a validar
 * @returns {object|null} Objeto com erro ou null se válido
 */
export const validateEmail = (email) => {
    if (!email) {
        return null; // Se vazio, deixar validateRequired tratar
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        return {
            field: 'email',
            message: 'Email inválido',
        };
    }
    return null;
};

/**
 * Valida valor monetário mínimo
 * @param {number|string} amount - Valor a validar
 * @param {number} min - Valor mínimo
 * @returns {object|null} Objeto com erro ou null se válido
 */
export const validateMinAmount = (amount, min = 0.01) => {
    const numAmount = typeof amount === 'string' ? parseFloat(amount) : amount;

    if (isNaN(numAmount) || numAmount < min) {
        // Formatar valor mínimo sem importar (evitar dependência circular)
        const formattedMin = new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL',
            minimumFractionDigits: 2,
        }).format(min);

        return {
            field: 'amount',
            message: `Valor deve ser no mínimo ${formattedMin}`,
        };
    }
    return null;
};

/**
 * Valida comprimento de string
 * @param {string} value - Valor a validar
 * @param {number} min - Comprimento mínimo
 * @param {number} max - Comprimento máximo
 * @param {string} fieldName - Nome do campo
 * @returns {object|null} Objeto com erro ou null se válido
 */
export const validateLength = (value, min, max, fieldName = 'Campo') => {
    if (!value) {
        return null; // Se vazio, deixar validateRequired tratar
    }

    const length = value.length;

    if (min && length < min) {
        return {
            field: fieldName.toLowerCase(),
            message: `${fieldName} deve ter no mínimo ${min} caracteres`,
        };
    }

    if (max && length > max) {
        return {
            field: fieldName.toLowerCase(),
            message: `${fieldName} deve ter no máximo ${max} caracteres`,
        };
    }

    return null;
};

/**
 * Valida data
 * @param {string|Date} date - Data a validar
 * @param {boolean} allowFuture - Permitir datas futuras (padrão: true)
 * @param {boolean} allowPast - Permitir datas passadas (padrão: true)
 * @returns {object|null} Objeto com erro ou null se válido
 */
export const validateDate = (date, allowFuture = true, allowPast = true) => {
    if (!date) {
        return null; // Se vazio, deixar validateRequired tratar
    }

    try {
        const dateObj = typeof date === 'string' ? new Date(date) : date;

        if (isNaN(dateObj.getTime())) {
            return {
                field: 'date',
                message: 'Data inválida',
            };
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const dateToValidate = new Date(dateObj);
        dateToValidate.setHours(0, 0, 0, 0);

        if (!allowFuture && dateToValidate > today) {
            return {
                field: 'date',
                message: 'Data não pode ser futura',
            };
        }

        if (!allowPast && dateToValidate < today) {
            return {
                field: 'date',
                message: 'Data não pode ser passada',
            };
        }

        return null;
    } catch (error) {
        return {
            field: 'date',
            message: 'Data inválida',
        };
    }
};

/**
 * Valida múltiplos campos de uma vez
 * @param {object} fields - Objeto com campos e regras { field: { value, rules } }
 * @returns {object} Objeto com erros { field: 'mensagem' }
 */
export const validateFields = (fields) => {
    const errors = {};

    Object.keys(fields).forEach((fieldName) => {
        const { value, rules } = fields[fieldName];

        for (const rule of rules) {
            let error = null;

            if (rule === 'required') {
                error = validateRequired(value, fieldName);
            } else if (rule.type === 'email') {
                error = validateEmail(value);
            } else if (rule.type === 'minAmount') {
                error = validateMinAmount(value, rule.value);
            } else if (rule.type === 'length') {
                error = validateLength(value, rule.min, rule.max, fieldName);
            } else if (rule.type === 'date') {
                error = validateDate(value, rule.allowFuture, rule.allowPast);
            }

            if (error) {
                errors[error.field] = error.message;
                break; // Parar na primeira regra que falhar
            }
        }
    });

    return errors;
};
