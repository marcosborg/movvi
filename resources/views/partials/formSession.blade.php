<script>
    // Always check the current cookie before sending credentials, files or receipt data.
    const refreshFormSession = (() => {
        const original = @json(\App\Http\Controllers\FormSessionController::context());
        let pending;
        async function check() {
            const response = await fetch('/form-session', {
                credentials: 'same-origin', cache: 'no-store', mode: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error();
            const session = await response.json();
            if (!session.token || session.context !== original) {
                alert('A sessão mudou ou terminou. Nada foi enviado. Confirme a conta antes de voltar a tentar.');
                window.location.assign(session.context === 'guest' ? '/login' : '/admin');
                throw new Error('session');
            }
            return session.token;
        }
        return () => pending || (pending = check().finally(() => { pending = null; }));
    })();

    function checkUploadSession(file, done) {
        refreshFormSession().then(token => {
            this.options.headers['X-CSRF-TOKEN'] = token;
            done();
        }, () => done('Não foi possível confirmar a sessão. Volte a tentar.'));
    }

    document.querySelectorAll('form[data-session-check]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (form.dataset.sending) return;
            if (form.querySelector('.dz-preview:not(.dz-complete), .dz-error')) {
                alert('Aguarde a conclusão do carregamento ou remova o ficheiro com erro.');
                return;
            }
            form.dataset.sending = '1';
            try {
                form.elements.namedItem('_token').value = await refreshFormSession();
                HTMLFormElement.prototype.submit.call(form);
            } catch (error) {
                delete form.dataset.sending;
                if (error.message !== 'session') alert('Não foi possível confirmar a sessão. Volte a tentar.');
            }
        });
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) document.querySelectorAll('form[data-session-check]').forEach(form => delete form.dataset.sending);
    });
</script>
