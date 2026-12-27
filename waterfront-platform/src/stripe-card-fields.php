<div class="wf-card-fields" role="group" aria-label="Card information" data-wf-card-fields>
    <div class="wf-card-number">
        <span id="wf-number-label">Card number</span>
        <div class="wf-stripe-field" data-element="cardNumber" aria-labelledby="wf-number-label"></div>
    </div>
    <div>
        <span id="wf-expiry-label">Expiration</span>
        <div class="wf-stripe-field" data-element="cardExpiry" aria-labelledby="wf-expiry-label"></div>
    </div>
    <div>
        <span id="wf-cvc-label">CVC</span>
        <div class="wf-stripe-field" data-element="cardCvc" aria-labelledby="wf-cvc-label"></div>
    </div>
    <div>
        <label for="wf-postal">Billing ZIP</label>
        <input id="wf-postal" data-wf-postal autocomplete="postal-code" inputmode="numeric" maxlength="5" placeholder="33301">
    </div>
</div>
