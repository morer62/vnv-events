(() => {
    const page = document.documentElement;
    if (page.hasAttribute('data-vnv-production-security-ready')) return;
    page.setAttribute('data-vnv-production-security-ready', '');

    let recaptchaScript;

    function loadRecaptcha(siteKey) {
        if (typeof window.grecaptcha?.ready === 'function') {
            return Promise.resolve();
        }
        if (!recaptchaScript) {
            recaptchaScript = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey);
                script.async = true;
                script.addEventListener('load', resolve, { once: true });
                script.addEventListener('error', () => {
                    script.remove();
                    recaptchaScript = null;
                    reject(new Error('Security script could not load.'));
                }, { once: true });
                document.head.append(script);
            });
        }
        return recaptchaScript;
    }

    async function securityToken(siteKey, action) {
        if (!siteKey) throw new Error('Security configuration is missing.');

        let timeout;
        const verification = loadRecaptcha(siteKey).then(() => new Promise((resolve, reject) => {
            window.grecaptcha.ready(() => {
                Promise.resolve().then(() => window.grecaptcha.execute(siteKey, { action })).then(resolve, reject);
            });
        }));
        try {
            return await Promise.race([
                verification,
                new Promise((_, reject) => {
                    timeout = window.setTimeout(() => reject(new Error('Security check timed out.')), 10000);
                }),
            ]);
        } finally {
            window.clearTimeout(timeout);
        }
    }

    const pending = new WeakSet();

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const tokenInput = form.querySelector('[data-vnv-production-action]');
        if (!tokenInput) return;

        event.preventDefault();
        if (pending.has(form)) return;
        pending.add(form);

        const status = form.querySelector('[data-vnv-production-security-status]');
        const button = event.submitter ?? form.querySelector('[type="submit"]');
        if (button) button.disabled = true;
        status.hidden = false;
        status.textContent = 'Verifying your request…';

        try {
            const token = await securityToken(tokenInput.dataset.siteKey, tokenInput.dataset.vnvProductionAction);
            if (!token) throw new Error('The security check did not return a token.');
            tokenInput.value = token;
            status.textContent = 'Sending your request…';
            HTMLFormElement.prototype.submit.call(form);
        } catch {
            status.textContent = 'We could not verify your request. Please try again or call (305) 204-5427.';
            if (button) button.disabled = false;
            pending.delete(form);
        }
    });
})();
