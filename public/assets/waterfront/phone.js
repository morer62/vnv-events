(() => {
    const digits = (value) => value.replace(/\D/g, "");
    const separator = /[() -]/;
    const format = (number) => "(" + number.slice(0, 3)
        + (number.length > 3 ? ") " + number.slice(3, 6) : "")
        + (number.length > 6 ? "-" + number.slice(6, 8) : "")
        + (number.length > 8 ? " " + number.slice(8) : "");

    for (const input of document.querySelectorAll("input[data-wf-us-phone]")) {
        function update(editing = false) {
            const raw = input.value;
            const prefix = /^\s*\+1/.test(raw) || (/^1/.test(digits(raw)) && digits(raw).length === 11);
            const number = digits(raw).slice(prefix ? 1 : 0);
            if (/[^0-9+(). \-]/.test(raw) || /\+(?!1)/.test(raw) || number.length > 10
                || (raw.includes("+") && (!prefix || raw.indexOf("+") !== raw.lastIndexOf("+")))) {
                input.setCustomValidity("Enter a 10-digit US phone number.");
                return;
            }
            input.setCustomValidity(raw.trim() && !/^[2-9]\d{2}[2-9]\d{6}$/.test(number)
                ? "Enter a 10-digit US phone number." : "");
            // Allow the country code to be typed before the national number.
            if (!number && raw.trim().startsWith("+")) return;
            const formatted = number ? format(number) : "";
            if (formatted === raw) return;
            const cursor = input.selectionStart ?? raw.length;
            const count = Math.max(0, digits(raw.slice(0, cursor)).length - (prefix ? 1 : 0));
            input.value = formatted;
            if (editing) {
                let position = 0;
                let remaining = count;
                while (position < formatted.length && remaining > 0) {
                    if (/\d/.test(formatted[position])) remaining--;
                    position++;
                }
                input.setSelectionRange(position, position);
            }
        }

        input.addEventListener("beforeinput", (event) => {
            if (event.inputType !== "deleteContentBackward" && event.inputType !== "deleteContentForward") return;
            const at = input.selectionStart;
            if (at === null || at !== input.selectionEnd) return;
            const back = event.inputType === "deleteContentBackward";
            const adjacent = back ? at - 1 : at;
            if (adjacent < 0 || !separator.test(input.value[adjacent] ?? "")) return;
            let end = adjacent;
            while (separator.test(input.value[end] ?? "")) end += back ? -1 : 1;
            if (end < 0 || end >= input.value.length) return;
            event.preventDefault();
            input.setRangeText("", back ? end : at, back ? at : end + 1, "start");
            update(true);
        });
        input.addEventListener("input", (event) => { if (!event.isComposing) update(true); });
        input.addEventListener("change", () => update());
        addEventListener("pageshow", () => update());
        update();
    }
})();
