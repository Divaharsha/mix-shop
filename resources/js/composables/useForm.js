import { reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useToast } from '@/stores/toast';
import { errorMessage } from '@/api/http';

/**
 * Reusable form state: values, per-field errors (client + server), submit state.
 *
 *   const form = useForm({ email: '' }, { email: [rules.required(), rules.email()] });
 *   await form.submit(() => api.save(form.data));
 */
const clone = (value) => JSON.parse(JSON.stringify(value));

export function useForm(initial, ruleSet = {}) {
    const { t } = useI18n();
    const toast = useToast();
    const data = reactive(clone(initial));
    const errors = reactive({});
    const submitting = ref(false);

    const clearErrors = () => Object.keys(errors).forEach((k) => delete errors[k]);

    function validateField(field) {
        delete errors[field];
        for (const rule of ruleSet[field] || []) {
            const failure = rule(data[field], data);
            if (failure) {
                errors[field] = t(failure[0], failure[1] || {});
                return false;
            }
        }
        return true;
    }

    function validate() {
        clearErrors();
        return Object.keys(ruleSet).map(validateField).every(Boolean);
    }

    /** Map Laravel 422 errors ({field: [msg]}) onto the form. */
    function setServerErrors(error) {
        const serverErrors = error?.response?.data?.errors;
        if (!serverErrors) return false;
        Object.entries(serverErrors).forEach(([key, messages]) => {
            errors[key] = Array.isArray(messages) ? messages[0] : messages;
        });
        return true;
    }

    async function submit(action, { successMessage = null, validateFirst = true } = {}) {
        if (validateFirst && !validate()) {
            toast.error(t('validation.fixErrors'));
            return { ok: false };
        }
        submitting.value = true;
        try {
            const result = await action(data);
            if (successMessage || result?.message) toast.success(successMessage || result.message);
            return { ok: true, result };
        } catch (error) {
            if (!setServerErrors(error) || !Object.keys(errors).length) {
                toast.error(errorMessage(error, t('common.error')));
            } else {
                toast.error(errorMessage(error));
            }
            return { ok: false, error };
        } finally {
            submitting.value = false;
        }
    }

    function reset(values = initial) {
        Object.assign(data, clone(values));
        clearErrors();
    }

    // reactive() unwraps the ref, so templates can use form.submitting directly.
    return reactive({ data, errors, submitting, validate, validateField, submit, reset, clearErrors, setServerErrors });
}
