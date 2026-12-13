/**
 * Client-side validation rules. Each rule returns null when valid, or
 * [i18nKey, params] when invalid. They mirror the Laravel FormRequest rules
 * so users get instant feedback; the server remains the source of truth.
 */
const isEmpty = (v) => v === null || v === undefined || (typeof v === 'string' && v.trim() === '');

export const rules = {
    required: () => (v) => (isEmpty(v) || v === false ? ['validation.required'] : null),
    email: () => (v) => (isEmpty(v) || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(v).trim()) ? null : ['validation.email']),
    mobile: () => (v) => {
        if (isEmpty(v)) return null;
        const digits = String(v).replace(/\D/g, '').replace(/^(91|0)(?=\d{10}$)/, '');
        return /^[6-9]\d{9}$/.test(digits) ? null : ['validation.mobile'];
    },
    pincode: () => (v) => (isEmpty(v) || /^[1-9]\d{5}$/.test(String(v).replace(/\s/g, '')) ? null : ['validation.pincode']),
    minLength: (min) => (v) => (isEmpty(v) || String(v).trim().length >= min ? null : ['validation.minLength', { min }]),
    maxLength: (max) => (v) => (isEmpty(v) || String(v).length <= max ? null : ['validation.maxLength', { max }]),
    min: (min) => (v) => (isEmpty(v) || Number(v) >= min ? null : ['validation.min', { min }]),
    max: (max) => (v) => (isEmpty(v) || Number(v) <= max ? null : ['validation.max', { max }]),
    number: () => (v) => (isEmpty(v) || !Number.isNaN(Number(v)) ? null : ['validation.number']),
    password: () => (v) => (isEmpty(v) || (String(v).length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) ? null : ['validation.password']),
    /** Any pattern check; `key` is the i18n message key. */
    pattern: (re, key) => (v) => (isEmpty(v) || re.test(String(v).trim()) ? null : [key]),
    sameAs:(field) => (v, form) => (v === form[field] ? null : ['validation.match']),
};

/** Common rule sets reused across forms. */
export const addressRules = {
    name: [rules.required(), rules.minLength(2), rules.maxLength(100)],
    phone: [rules.required(), rules.mobile()],
    line1: [rules.required(), rules.minLength(5), rules.maxLength(255)],
    line2: [rules.maxLength(255)],
    landmark: [rules.maxLength(255)],
    city: [rules.required(), rules.maxLength(100)],
    district: [rules.required(), rules.maxLength(100)],
    state: [rules.required(), rules.maxLength(100)],
    pincode: [rules.required(), rules.pincode()],
};
