// Only the active provider handles card details. Never send browser-collected card data to the club.
(() => {
    const form = document.querySelector('[data-wf-card]');
    if (!form) return;
    const endpoint = form.getAttribute('action');
    const {provider, key, location: locationId, environment, amount} = form.dataset;
    const stripeMode = provider === 'stripe';
    if (!stripeMode && provider !== 'square') return;
    const sdkUrl = stripeMode ? 'https://js.stripe.com/v3/'
        : 'https://' + (environment === 'sandbox' ? 'sandbox.' : '') + 'web.squarecdn.com/v1/square.js';
    const open = form.querySelector('[data-wf-card-open]');
    const close = form.querySelector('[data-wf-card-close]');
    const body = form.querySelector('#wf-card-body');
    const fields = form.querySelector('[data-wf-card-fields]');
    const saved = form.querySelector('[name="saved_method"]');
    const submit = form.querySelector('[data-wf-card-submit]');
    const status = form.querySelector('[data-wf-card-status]');
    const label = submit.textContent;
    let busy = false, ready = false, checking = false, confirmed = false, retryAt = 0;
    let card, stripe, sdk;

    function report(message, error = false) {
        status.textContent = message;
        status.classList.toggle('is-error', error);
    }

    function update() {
        const remaining = Math.ceil((retryAt - Date.now()) / 1000);
        const waiting = remaining > 0;
        submit.disabled = busy || (!ready && !checking) || confirmed || waiting;
        submit.textContent = busy ? 'Please wait…' : waiting ? 'Try again in ' + remaining + 's'
            : checking ? 'Check payment status' : label;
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
            card = stripe.elements().create('card', {
                style: {base: {color:'#163f34', fontFamily:'system-ui, sans-serif', fontSize:'16px',
                    '::placeholder':{color:'#566b65'}}, invalid:{color:'#963d33'}},
                disableLink: true,
            });
            let cardComplete = false;
            const selectCard = () => {
                fields.hidden = Boolean(saved?.value);
                ready = Boolean(saved?.value) || cardComplete;
                update();
            };
            card.on('change', event => {
                if (checking) return;
                cardComplete = event.complete;
                selectCard();
                if (busy) return;
                report(event.error?.message || '', Boolean(event.error));
            });
            card.mount(fields);
            if (saved) {
                saved.addEventListener('change',selectCard);
                selectCard();
            }
        } else {
            card = await window.Square.payments(key,locationId).card({
                style: {input: {fontSize:'16px', color:'#163f34'}, '.input-container': {borderColor:'#c2d2c6'}},
            });
            await card.attach('#wf-payment-form [data-wf-card-fields]');
            ready = true;
        }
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
            fields.replaceChildren();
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
        data.set('action', action);
        for (const [name,value] of Object.entries(fields)) data.set(name, value);
        const abort = new AbortController();
        const timeout = window.setTimeout(() => abort.abort(), 30000);
        try {
            const response = await fetch(endpoint, {
                method:'POST', headers:{Accept:'application/json'}, body:data,
                credentials:'same-origin', redirect:'error', signal:abort.signal,
            });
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
        report('Payment submitted. Updating your membership details…');
        // A hash-only navigation leaves the old form on screen. Always re-fetch the server's statement.
        window.location.replace(endpoint+'?refresh='+Date.now()+'#membership-billing');
    }

    function pendingPayment() {
        checking = true;
        report('Your payment is being checked. Please check its status before trying again.');
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || (!ready && !checking) || confirmed || Date.now() < retryAt) return;
        busy = true;
        update();
        report(checking ? 'Checking payment status…' : 'Confirming your payment…');
        let transmitted = false;
        try {
            const prepared = await request('annual-card-prepare');
            if (prepared.status === 'confirmed') return confirmedPayment();
            if (prepared.status !== 'ready') return pendingPayment();
            if (checking && !prepared.action_required) {
                checking = false;
                report('No payment was confirmed. Review your card and submit again when ready.');
                return;
            }
            const confirmData = {};
            if (prepared.reference) confirmData.reference = prepared.reference;
            if (stripeMode) {
                if (!prepared.client_secret) throw new Error('Missing reference');
                transmitted = true;
                const result = prepared.action_required
                    ? await stripe.confirmCardPayment(prepared.client_secret)
                    : await stripe.confirmCardPayment(prepared.client_secret, {payment_method:prepared.payment_method || {card}});
                if (result.error) {
                    if (['card_error','validation_error'].includes(result.error.type)) {
                        checking = false;
                        const detail = result.error.message || '';
                        report(detail && !/\b(test|sandbox|live mode)\b/i.test(detail)
                            ? detail : 'Please review your payment method or contact Waterfront for assistance.',true);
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
            const completion = await request('annual-card-confirm',confirmData);
            if (completion.status === 'confirmed') return confirmedPayment();
            pendingPayment();
        } catch (error) {
            if (error.status === 422) {
                checking = false;
                report(error.message,true);
            } else if (transmitted || checking) {
                pendingPayment();
            } else {
                report(error.status ? error.message : 'Unable to connect. Check your connection and try again.',true);
            }
        } finally {
            busy = false;
            update();
        }
    });
    open.disabled = false;
})();
