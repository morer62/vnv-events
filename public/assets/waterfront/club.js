(() => {
  const dialogs = [...document.querySelectorAll("dialog[data-slug]")];
  let origin = null;
  const wizard = document.querySelector("#wfInterestWizard");
  const form = wizard?.querySelector("form");
  const lookup = form?.querySelector("#wfInterestLocation");
  const check = form?.querySelector("[data-wf-check-location]");
  const error = form?.querySelector("[data-wf-error]");
  const proof = form?.elements.location_proof;
  const steps = [...(form?.querySelectorAll("[data-vnv-step]") || [])];
  const choices = [...(form?.querySelectorAll("[name='interests[]']") || [])];
  let step = 1;
  let launcher = null;
  let lookupSequence = 0;
  let pendingLookup = null;
  const experienceInterests = {
    "mimosa-cruise": "waterfront-brunch",
    "mother-daughter-spa": "with-the-kids",
    "mother-son-chefs-table": "with-the-kids",
    "morning-terrace": "move-together",
    "valentine-supper": "night-out",
    "waterfront-gala": "night-out",
  };

  function showError(message) {
    if (!error) return;
    error.textContent = message;
    error.hidden = !message;
    if (message && wizard?.open) error.scrollIntoView({block: "nearest"});
  }

  function showStep(next, focus = true) {
    if (!form) return;
    step = next;
    steps.forEach((panel, index) => panel.hidden = index + 1 !== next);
    wizard.querySelectorAll("[data-vnv-step-dot]").forEach((dot) => {
      dot.classList.toggle("is-active", Number(dot.dataset.vnvStepDot) <= next);
    });
    wizard.querySelector("[data-wf-progress]").textContent = `Step ${next} of 3 · ${["Location", "Interests", "Contact"][next - 1]}`;
    if (focus) steps[next - 1].querySelector("h3").focus();
  }

  function showMap(lat, lng) {
    const map = form?.querySelector("[data-wf-map]");
    if (!map) return;
    const located = Number.isFinite(lat) && Number.isFinite(lng);
    const bbox = located ? [lng - .12, lat - .095, lng + .12, lat + .095].join(",") : "-80.77,25.39,-79.86,26.97";
    const params = new URLSearchParams({bbox, layer: "mapnik"});
    if (located) params.set("marker", `${lat},${lng}`);
    const src = `https://www.openstreetmap.org/export/embed.html?${params}`;
    if (map.getAttribute("src") !== src) map.src = src;
    map.hidden = false;
    map.title = located ? "Map of your verified city or ZIP area" : "Map of the club’s South Florida area";
    const link = form.querySelector("[data-wf-map-link]");
    link.href = located ? `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=12/${lat}/${lng}` : "https://www.openstreetmap.org/#map=8/26.2/-80.33";
    link.hidden = false;
  }

  function limitChoices() {
    const full = choices.filter((choice) => choice.checked).length >= 3;
    choices.forEach((choice) => choice.disabled = full && !choice.checked);
    const next = steps[1]?.querySelector("[data-vnv-next]");
    if (next) next.textContent = choices.some((choice) => choice.checked) ? "Continue →" : "Skip for now →";
  }

  function openInterest(source) {
    if (!wizard || wizard.open) return;
    const activeExperience = source?.closest("dialog[data-slug]");
    launcher = activeExperience ? origin : source;
    if (activeExperience) {
      history.replaceState(null, "", "#experiences");
      synchronize();
    }
    const suggested = experienceInterests[source?.dataset.interest];
    if (suggested && choices.filter((choice) => choice.checked).length < 3) {
      choices.find((choice) => choice.value === suggested).checked = true;
    }
    limitChoices();
    wizard.showModal();
    const result = form?.querySelector("[data-wf-location-result]");
    if (form) {
      if (step === 1) showMap(Number(result.dataset.lat ?? NaN), Number(result.dataset.lng ?? NaN));
      showStep(step, false);
    }
    wizard.querySelector("[data-wf-interest-close]").focus();
  }

  async function verifyLocation() {
    if (!lookup.value.trim()) {
      showError("Enter your Florida city or ZIP code.");
      lookup.focus();
      return;
    }
    pendingLookup?.abort();
    const sequence = ++lookupSequence;
    pendingLookup = new AbortController();
    const timeout = setTimeout(() => {
      if (sequence === lookupSequence) pendingLookup.abort();
    }, 9000);
    showError("");
    check.disabled = true;
    check.textContent = "Checking…";
    proof.value = "";
    steps[0].querySelector("[data-vnv-next]").disabled = true;
    try {
      const response = await fetch(form.getAttribute("action"), {
        method: "POST",
        credentials: "same-origin",
        signal: pendingLookup.signal,
        body: new URLSearchParams({action: "verify_location", _token: form.elements._token.value, location: lookup.value}),
      });
      const data = await response.json();
      if (sequence !== lookupSequence) return;
      if (!response.ok || !data.proof || !data.location) {
        showError(data.error || "We couldn’t verify your location. Try again.");
        return;
      }
      const {city, county, lat, lng} = data.location;
      proof.value = data.proof;
      form.querySelector("[data-wf-location-label]").textContent = `${city} · ${county} County`;
      form.querySelector("[data-wf-location-caption]").textContent = "You’re in the club’s area.";
      showMap(lat, lng);
      steps[0].querySelector("[data-vnv-next]").disabled = false;
    } catch {
      if (sequence === lookupSequence) showError("Location lookup didn’t respond. Please try again.");
    } finally {
      clearTimeout(timeout);
      if (sequence === lookupSequence) {
        check.disabled = false;
        check.textContent = "Check my area";
      }
    }
  }
  function synchronize() {
    const slug = location.hash.slice(1);
    dialogs.forEach((dialog) => {
      const show = dialog.dataset.slug === slug;
      if (show && !dialog.open) {
        origin = document.activeElement;
        dialog.showModal();
        dialog.querySelector(".dialog-close").focus();
      } else if (!show && dialog.open) {
        dialog.close();
        dialog.querySelectorAll("video").forEach((video) => video.pause());
        if (origin && origin.isConnected) origin.focus();
      }
    });
  }
  document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-wf-interest-open]");
    if (trigger && wizard?.showModal) {
      event.preventDefault();
      openInterest(trigger);
    }
    if (event.target.closest(".dialog-close")) {
      history.replaceState(null, "", "#experiences");
      synchronize();
    }
  });
  dialogs.forEach((dialog) =>
    dialog.addEventListener("cancel", (event) => {
      event.preventDefault();
      history.replaceState(null, "", "#experiences");
      synchronize();
    }),
  );
  wizard?.addEventListener("click", (event) => {
    if (event.target.closest("[data-wf-interest-close]")) wizard.close();
    if (event.target === wizard) {
      const rect = wizard.getBoundingClientRect();
      if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) wizard.close();
    }
  });
  wizard?.addEventListener("close", () => {
    (launcher || document.querySelector("[data-wf-interest-open]"))?.focus({preventScroll: true});
  });
  if (form) {
    check.addEventListener("click", verifyLocation);
    lookup.addEventListener("input", () => {
      lookupSequence++;
      pendingLookup?.abort();
      check.disabled = false;
      check.textContent = "Check my area";
      proof.value = "";
      steps[0].querySelector("[data-vnv-next]").disabled = true;
      form.querySelector("[data-wf-location-label]").textContent = "South Florida";
      form.querySelector("[data-wf-location-caption]").textContent = "Broward, Miami-Dade and Palm Beach County.";
      showMap(NaN, NaN);
      showError("");
    });
    lookup.addEventListener("keydown", (event) => {
      if (event.key === "Enter") {
        event.preventDefault();
        if (!check.disabled) verifyLocation();
      }
    });
    choices.forEach((choice) => choice.addEventListener("change", limitChoices));
    form.addEventListener("click", (event) => {
      if (event.target.closest("[data-vnv-back]")) {
        showError("");
        showStep(step - 1);
        if (step === 1 && form.querySelector("[data-wf-map]").hidden) {
          const result = form.querySelector("[data-wf-location-result]");
          showMap(Number(result.dataset.lat ?? NaN), Number(result.dataset.lng ?? NaN));
        }
      }
      if (event.target.closest("[data-vnv-next]") && (step !== 1 || proof.value)) {
        showError("");
        showStep(step + 1);
      }
    });
    form.addEventListener("submit", (event) => {
      if (step === 3 && proof.value && form.reportValidity()) return;
      event.preventDefault();
      event.stopPropagation();
      if (step === 3 && !proof.value) {
        showStep(1);
        showError("Confirm your city or ZIP code again.");
      }
    });
    if (proof.value && error && !error.hidden) step = 3;
  }
  addEventListener("hashchange", synchronize);
  synchronize();
  const incoming = new URL(location.href);
  const joinFromPortal = incoming.searchParams.get("join") === "1" && !incoming.searchParams.has("verify");
  if (wizard?.dataset.open === "1" || joinFromPortal) {
    if (joinFromPortal) {
      incoming.searchParams.delete("join");
      // The fragment points no-script visitors to the interest section.
      if (incoming.hash === "#interest") incoming.hash = "";
      history.replaceState(history.state, "", incoming);
      window.scrollTo({top:0,behavior:"instant"});
    }
    openInterest(null);
  }
})();
