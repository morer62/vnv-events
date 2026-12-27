// Only the active provider handles card details. Never send browser-collected card data to the club.
(() => {
    const form = document.querySelector('[data-wf-card]');
    if (!form) return;
    const endpoint = new URL(form.getAttribute('action'), window.location.href);
    const ticket = form.hasAttribute('data-wf-ticket');
    if (endpoint.origin !== window.location.origin || (ticket
        ? !endpoint.pathname.endsWith('/index.php') || endpoint.searchParams.get('view') !== 'tickets'
        : !endpoint.pathname.endsWith('/membership-access.php'))) return;
    const {provider, key, location: locationId, environment, amount, setup} = form.dataset;
    const prepareAction = ticket ? 'ticket-card-prepare' : setup === 'card' ? 'card-add' : setup === 'renewal' ? 'subscription-card-prepare' : 'annual-card-prepare';
    const confirmAction = ticket ? 'ticket-card-confirm' : setup === 'card' ? 'card-confirm' : setup === 'renewal' ? 'subscription-card-confirm' : 'annual-card-confirm';
    const stripeMode = provider === 'stripe';
    if (!stripeMode && provider !== 'square') return;
    const sdkUrl = stripeMode ? 'https://js.stripe.com/v3/'
        : 'https://' + (environment === 'sandbox' ? 'sandbox.' : '') + 'web.squarecdn.com/v1/square.js';
    const open = form.querySelector('[data-wf-card-open]');
    const close = form.querySelector('[data-wf-card-close]');
    const body = form.querySelector('#wf-card-body');
    const fields = form.querySelector('[data-wf-card-fields]');
    const saved = form.querySelector('[name="saved_method"]');
    const consent = form.querySelector('[name="save_card"]');
    const preferences = form.querySelector('.wf-card-options');
    const postal = form.querySelector('[data-wf-postal]');
    const submit = form.querySelector('[data-wf-card-submit]');
    const status = form.querySelector('[data-wf-card-status]');
    const label = submit.textContent;
    let busy = false, ready = false, checking = false, confirmed = false, retryAt = 0;
    let card, stripe, sdk;

    function report(message, error = false) {
        status.textContent = message;
        status.classList.toggle('is-error', error);
    }

    function cardMessage(detail) {
        return detail && !/\b(test|sandbox|live mode)\b/i.test(detail)
            ? detail : 'Please review your payment method or contact Waterfront for assistance.';
    }

    function update() {
        const remaining = Math.ceil((retryAt - Date.now()) / 1000);
        const waiting = remaining > 0;
        submit.disabled = busy || (!ready && !checking) || confirmed || waiting || (setup === 'card' && !consent.checked);
        if (preferences) preferences.disabled = busy || checking;
        if (saved) saved.disabled = busy || checking;
        submit.textContent = busy ? 'Please wait…' : waiting ? 'Try again in ' + remaining + 's'
            : checking ? (setup ? 'Check card status' : 'Check payment status') : label;
        close.disabled = busy;
        form.setAttribute('aria-busy', String(busy));
        if (waiting) window.setTimeout(update, 1000);
    }

    function loadProvider() {
        if (sdk) return sdk;
        sdk = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const fail = () => {
                clearTimeout(timeout);
                script.remove();
                sdk = null;
                reject(new Error('Unavailable'));
            };
            const timeout = window.setTimeout(fail, 15000);
            script.src = sdkUrl;
            script.onerror = fail;
            script.onload = () => {
                clearTimeout(timeout);
                if (stripeMode ? !window.Stripe : !window.Square) return fail();
                resolve();
            };
            document.head.append(script);
        });
        return sdk;
    }

    async function mountCard() {
        await loadProvider();
        if (stripeMode) {
            stripe = window.Stripe(key);
            const elements = stripe.elements();
            const style = {
                style: {base: {color:'#163f34', fontFamily:'system-ui, sans-serif', fontSize:'16px',
                    '::placeholder':{color:'#566b65'}}, invalid:{color:'#963d33'}},
            };
            const complete = new Set();
            const targets = fields.querySelectorAll('[data-element]');
            const selectCard = () => {
                const usingSaved = Boolean(saved?.value);
                fields.hidden = usingSaved;
                if (preferences) {
                    preferences.querySelector('[data-wf-new-card]').hidden = usingSaved;
                    if (!usingSaved && preferences.querySelector('input:checked')) consent.checked = true;
                }
                ready = usingSaved || (complete.size === targets.length && /^\d{5}$/.test(postal.value));
                update();
            };
            for (const target of targets) {
                const type = target.dataset.element;
                const element = elements.create(type, type === 'cardNumber' ? {...style, showIcon:true} : style);
                if (type === 'cardNumber') card = element;
                element.on('change', event => {
                    if (checking) return;
                    if (event.complete) complete.add(type);
                    else complete.delete(type);
                    selectCard();
                    if (!busy) report(event.error ? cardMessage(event.error.message) : '', Boolean(event.error));
                });
                element.mount(target);
            }
            postal.addEventListener('input', () => {
                postal.value = postal.value.replace(/\D/g, '').slice(0,5);
                selectCard();
            });
            saved?.addEventListener('change', selectCard);
            selectCard();
        } else {
            card = await window.Square.payments(key,locationId).card({
                style: {input: {fontSize:'16px', color:'#163f34'}, '.input-container': {borderColor:'#c2d2c6'}},
            });
            await card.attach('#wf-payment-form [data-wf-card-fields]');
            ready = true;
        }
    }

    if (preferences) {
        preferences.addEventListener('change', event => {
            if (event.target === consent && !consent.checked) {
                for (const option of preferences.querySelectorAll('input')) option.checked = false;
            } else if (event.target.checked && !saved?.value) {
                consent.checked = true;
            }
        });
    } else {
        consent?.addEventListener('change', update);
    }
    open.addEventListener('click', async () => {
        if (busy || confirmed) return;
        open.setAttribute('aria-expanded','true');
        body.hidden = false;
        open.hidden = true;
        close.focus({preventScroll:true});
        if (card) return;
        busy = true;
        update();
        report('Preparing your secure card form…');
        try {
            await mountCard();
            report('');
            if (fields.getBoundingClientRect().bottom > window.innerHeight) {
                body.scrollIntoView({block:'nearest'});
            }
        } catch {
            card = null;
            if (stripeMode) {
                for (const target of fields.querySelectorAll('[data-element]')) target.replaceChildren();
            } else fields.replaceChildren();
            body.hidden = true;
            open.hidden = false;
            open.setAttribute('aria-expanded','false');
            report('The card form could not load. Check your connection and try again.',true);
            open.focus();
        } finally {
            busy = false;
            update();
        }
    });
    close.addEventListener('click', () => {
        if (busy) return;
        body.hidden = true;
        open.hidden = false;
        open.setAttribute('aria-expanded','false');
        open.focus();
        if (!checking) report('');
    });

    async function request(action, fields = {}) {
        const data = new FormData(form);
        if (saved?.value) data.set('saved_method',saved.value);
        for (const option of preferences?.querySelectorAll('input:checked') ?? []) data.set(option.name,option.value);
        data.set('action', action);
        for (const [name,value] of Object.entries(fields)) data.set(name, value);
        const abort = new AbortController();
        const timeout = window.setTimeout(() => abort.abort(), 30000);
        try {
            const response = await fetch(endpoint, {
                method:'POST', headers:{Accept:'application/json'}, body:data,
                credentials:'same-origin', redirect:'error', signal:abort.signal,
            });
            if (!response.headers.get('content-type')?.includes('application/json')) {
                const error = new Error('Refresh your membership page and try again.');
                error.status = response.status || 503;
                throw error;
            }
            const result = await response.json();
            if (!response.ok) {
                if (response.status === 429 && Number(result.retry_after) > 0) {
                    retryAt = Date.now() + Math.min(300,Number(result.retry_after))*1000;
                }
                const error = new Error(result.message || 'Payment could not be completed.');
                error.status = response.status;
                throw error;
            }
            return result;
        } finally {
            window.clearTimeout(timeout);
        }
    }

    function confirmedPayment() {
        confirmed = true;
        body.hidden = true;
        open.hidden = true;
        if (ticket) {
            report('Payment confirmed. Opening My Tickets…');
            window.location.replace(new URL('index.php?view=tickets', endpoint).href);
            return;
        }
        report(setup ? 'Card saved. Updating your account…' : 'Payment submitted. Updating your membership details…');
        if (form.hasAttribute('data-wf-first-payment')) {
            window.location.replace(new URL('index.php?view=home', endpoint).href);
            return;
        }
        // A hash-only navigation leaves the old form on screen. Always re-fetch the server's statement.
        endpoint.searchParams.set('refresh',String(Date.now()));
        endpoint.hash = setup === 'card' ? 'payment-methods' : setup === 'renewal' ? 'renewals' : 'membership-billing';
        window.location.replace(endpoint.href);
    }

    function pendingPayment() {
        checking = true;
        report(setup ? 'Checking your card. Please review its status before trying again.' : 'Your payment is being checked. Please check its status before trying again.');
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || (!ready && !checking) || confirmed || Date.now() < retryAt) return;
        busy = true;
        update();
        report(setup ? 'Saving your card…' : checking ? 'Checking payment status…' : 'Confirming your payment…');
        let transmitted = false;
        try {
            const prepared = await request(prepareAction);
            if (prepared.status === 'confirmed') return confirmedPayment();
            if (prepared.status !== 'ready') return pendingPayment();
            if (checking && !prepared.action_required) {
                checking = false;
                report(setup ? 'Review your card and save it again.' : 'No payment was confirmed. Review your card and submit again when ready.');
                return;
            }
            const confirmData = {};
            if (prepared.reference) confirmData.reference = prepared.reference;
            if (prepared.setup) confirmData.setup = prepared.setup;
            if (stripeMode) {
                if (!prepared.client_secret) throw new Error('Missing reference');
                transmitted = true;
                const details = prepared.action_required ? undefined : {payment_method:prepared.payment_method || {
                    card, billing_details:{address:{postal_code:postal.value}}
                }};
                const result = setup
                    ? await stripe.confirmCardSetup(prepared.client_secret, details)
                    : await stripe.confirmCardPayment(prepared.client_secret, details);
                if (result.error) {
                    if (['card_error','validation_error'].includes(result.error.type)) {
                        checking = false;
                        report(cardMessage(result.error.message),true);
                        return;
                    }
                    return pendingPayment();
                }
            } else {
                if (!prepared.reference) throw new Error('Missing reference');
                const result = await card.tokenize({amount, currencyCode:'USD', intent:'CHARGE',
                    customerInitiated:true, sellerKeyedIn:false});
                if (result.status !== 'OK' || !result.token) {
                    report('Check your card details and try again.',true);
                    return;
                }
                confirmData.square_token = result.token;
                transmitted = true;
            }
            const completion = await request(confirmAction,confirmData);
            if (completion.status === 'confirmed') return confirmedPayment();
            pendingPayment();
        } catch (error) {
            if (error.status === 422) {
                checking = false;
                report(error.message,true);
            } else if (transmitted || checking) {
                pendingPayment();
            } else {
                report(error.status ? error.message : 'We could not reach Waterfront. Refresh the page and try again.',true);
            }
        } finally {
            busy = false;
            update();
        }
    });
    open.disabled = false;
})();
