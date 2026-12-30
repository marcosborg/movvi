<script>
(() => {
    const form = document.currentScript.closest('form');
    const type = form.querySelector('#identity_type, #identification_type');
    const fields = {CC:'citizen_card_expires_at', BI:'citizen_card_expires_at', TR:'residence_permit_expires_at', PASS:'passport_expires_at'};
    function updateIdentity() {
        form.querySelectorAll('[data-identity-expiry]').forEach(group => {
            const input = group.querySelector('input');
            group.hidden = fields[type.value] !== group.dataset.identityExpiry;
            input.disabled = group.hidden;
            input.required = !group.hidden;
        });
    }
    if (type) {
        type.addEventListener('change', updateIdentity);
        updateIdentity();
    }
    function parseDate(value) {
        const yearFirst = value.match(/^(\d{4})([/.-])(\d{1,2})\2(\d{1,2})$/);
        const monthFirst = value.match(/^(\d{1,2})([/.-])(\d{1,2})\2(\d{4})$/);
        if (!yearFirst && !monthFirst) return null;
        const year = yearFirst ? yearFirst[1] : monthFirst[4];
        let month = Number(yearFirst ? yearFirst[3] : monthFirst[1]);
        let day = Number(yearFirst ? yearFirst[4] : monthFirst[3]);
        if (!yearFirst && month > 12) [month, day] = [day, month];
        if (!Number(year) || month < 1 || month > 12 || day < 1 ||
            day > new Date(Date.UTC(Number(year), month, 0)).getUTCDate()) return null;

        const mm = String(month).padStart(2, '0');
        const dd = String(day).padStart(2, '0');
        return {display: mm + '/' + dd + '/' + year, iso: year + '-' + mm + '-' + dd};
    }

    const dates = form.querySelectorAll('input.date, input[type=date], input[id$="_expires_at"]');
    dates.forEach(input => {
        const value = input.getAttribute('value') || '';
        input.classList.remove('date');
        input.type = 'text';
        input.placeholder = 'MM/DD/AAAA';
        input.title = 'Mês/dia/ano, por exemplo 12/31/2030. Também aceita 2030-12-31.';
        input.value = parseDate(value.trim())?.display ?? value;
        function validate(format) {
            const text = input.value.trim();
            const date = parseDate(text);
            input.setCustomValidity(text && !date ? 'Indique uma data válida. ' + input.title : '');
            if (format && date) input.value = date.display;
        }
        input.addEventListener('input', () => validate(false));
        input.addEventListener('change', () => validate(true));
    });
    form.addEventListener('formdata', event => {
        dates.forEach(input => {
            if (input.disabled || !event.formData.has(input.name)) return;
            const date = parseDate(input.value.trim());
            if (date) event.formData.set(input.name, date.iso);
        });
    });
})();
</script>
