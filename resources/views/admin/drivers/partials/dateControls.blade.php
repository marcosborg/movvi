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
    form.querySelectorAll('input.date, input[type=date], input[id$="_expires_at"]').forEach(input => {
        const value = input.value;
        input.classList.remove('date');
        input.type = 'text';
        input.placeholder = 'MM/DD/AAAA';
        input.title = 'Mês/dia/ano, por exemplo 12/31/2030';
        input.value = value.replace(/^(\d{4})-(\d{2})-(\d{2})$/, '$2/$3/$1');
        input.pattern = '[0-9]{2}/[0-9]{2}/[0-9]{4}';
        input.maxLength = 10;
    });
})();
</script>
