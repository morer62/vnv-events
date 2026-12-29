(() => {
  const mast = document.querySelector("[data-wf-site-header]");
  const menu = mast?.querySelector("nav");
  const menuToggle = mast?.querySelector("[data-wf-menu-toggle]");
  if (menu && menuToggle) {
    const mobileNav = window.matchMedia("(max-width: 960px)");
    const setMenu = (open) => {
      menu.hidden = mobileNav.matches && !open;
      menuToggle.hidden = !mobileNav.matches;
      menuToggle.setAttribute("aria-expanded", String(mobileNav.matches && open));
    };
    const closeMenu = (returnFocus = false) => {
      if (!mobileNav.matches || menu.hidden) return;
      setMenu(false);
      if (returnFocus) menuToggle.focus({preventScroll: true});
    };
    setMenu(false);
    mobileNav.addEventListener("change", () => {
      const focusWasInside = menu.contains(document.activeElement);
      const focusWasToggle = document.activeElement === menuToggle;
      setMenu(false);
      if (mobileNav.matches && focusWasInside) menuToggle.focus({preventScroll: true});
      if (!mobileNav.matches && focusWasToggle) menu.querySelector("a")?.focus({preventScroll: true});
    });
    menuToggle.addEventListener("click", () => setMenu(menu.hidden));
    menu.addEventListener("click", (event) => {
      if (event.target.closest("a")) closeMenu(menu.contains(document.activeElement));
    });
    document.addEventListener("click", (event) => {
      if (!mast.contains(event.target)) closeMenu(menu.contains(document.activeElement));
    });
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && !document.querySelector("dialog[open]")) closeMenu(true);
    });
  }
  const preview = document.querySelector(".wf-hero-preview");
  if (preview) {
    const toggle = document.querySelector(".wf-preview-toggle");
    const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let enabled = !motion.matches;
    let visible = false;
    const syncPreview = () => {
      if (enabled && visible && !document.hidden && !document.querySelector("dialog[open]")) {
        preview.play().catch(() => {
          // A browser may require a tap to start playback.
          toggle.textContent = "Play preview";
        });
      } else {
        preview.pause();
      }
    };
    toggle.hidden = false;
    toggle.addEventListener("click", () => {
      enabled = preview.paused;
      syncPreview();
    });
    preview.addEventListener("play", () => { toggle.textContent = "Pause preview"; });
    preview.addEventListener("pause", () => { toggle.textContent = "Play preview"; });
    motion.addEventListener("change", () => {
      enabled = !motion.matches;
      syncPreview();
    });
    document.addEventListener("visibilitychange", syncPreview);
    const dialogObserver = new MutationObserver(syncPreview);
    document.querySelectorAll("dialog").forEach(dialog => {
      dialogObserver.observe(dialog, { attributeFilter: ["open"] });
    });
    new IntersectionObserver(([entry]) => {
      visible = entry.isIntersecting;
      syncPreview();
    }).observe(preview);
  }
  const dialogs = [...document.querySelectorAll("dialog[data-slug]")];
  let origin = null;
  const wizard = document.querySelector("#wfInterestWizard");
  const invitation = document.querySelector("#wfInterestInvitation");
  const form = wizard?.querySelector("form");
  const lookup = form?.querySelector("#wfInterestLocation");
  const check = form?.querySelector("[data-wf-check-location]");
  const error = form?.querySelector("[data-wf-error]");
  const proof = form?.elements.location_proof;
  const steps = [...(form?.querySelectorAll("[data-vnv-step]") || [])];
  const choices = [...(form?.querySelectorAll("[name='interests[]']") || [])];
  const paths = [...(form?.querySelectorAll("fieldset[data-program]") || [])];
  const program = form?.elements.program;
  let step = 1;
  let launcher = null;
  let lookupSequence = 0;
  let pendingLookup = null;
  let suggestionTimer;
  let pendingSuggestions;
  let suggestions = [];
  let suggestionIndex = -1;
  const suggestionBox = form?.querySelector("[data-wf-suggestions]");
  const suggestionList = suggestionBox?.querySelector("[role=listbox]");
  const invitationKey = "waterfront-invitation-seen-v1";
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
    const labels = ["Profile & location", program.value === "sponsor" ? "Your experience" : "Interests", "Account"];
    wizard.querySelector("[data-wf-progress]").textContent = `Step ${next} of 3 · ${labels[next - 1]}`;
    if (focus) {
      wizard.scrollTop = 0;
      const heading = next === 2 ? paths.find(path => !path.disabled) : steps[next - 1];
      heading?.querySelector("h3").focus({preventScroll:true});
    }
  }

  function showMap(lat, lng) {
    const map = form?.querySelector("[data-wf-map]");
    if (!map) return;
    const located = Number.isFinite(lat) && Number.isFinite(lng);
    const expanded = form.querySelector("[data-wf-location-result]").dataset.expanded === "1";
    const bbox = located ? [lng - .12, lat - .095, lng + .12, lat + .095].join(",")
      : expanded ? "-87.7,24.3,-79.8,31.1" : "-80.77,25.39,-79.86,26.97";
    const params = new URLSearchParams({bbox, layer: "mapnik"});
    if (located) params.set("marker", `${lat},${lng}`);
    const src = `https://www.openstreetmap.org/export/embed.html?${params}`;
    if (map.getAttribute("src") !== src) map.src = src;
    map.hidden = false;
    map.title = located ? "Map of your verified city or ZIP area" : "Regional reference map";
    const link = form.querySelector("[data-wf-map-link]");
    link.href = located ? `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=12/${lat}/${lng}`
      : expanded ? "https://www.openstreetmap.org/#map=6/27.7/-83.5" : "https://www.openstreetmap.org/#map=8/26.2/-80.33";
    link.hidden = false;
  }

  function updateProgram() {
    for (const path of paths) {
      path.disabled = path.hidden = path.dataset.program !== program.value;
    }
    form.querySelector("[data-wf-location-help]").textContent = program.value === "sponsor"
      ? "Where will you host? We save only the city and county."
      : "Where are you based? We save only the city and county.";
    steps[0].querySelector("[data-vnv-next]").disabled = !proof.value || !program.value;
  }

  function validChoices() {
    const path = paths.find(item => !item.disabled);
    if (!path?.querySelector("input[type=checkbox]:checked:not([name=commitment])")) {
      showError(program.value === "sponsor" ? "Choose at least one experience category." : "Choose at least one interest.");
      path?.querySelector("input[type=checkbox]")?.focus({preventScroll:true});
      return false;
    }
    return path.reportValidity();
  }

  function rememberInvitation() {
    try { sessionStorage.setItem(invitationKey, "1"); } catch {}
  }

  function openInterest(source) {
    if (!wizard?.showModal || wizard.open) return;
    rememberInvitation();
    if (invitation?.open) invitation.close();
    const activeExperience = source?.closest("dialog[data-slug]");
    launcher = activeExperience ? origin : source;
    if (activeExperience) {
      history.replaceState(null, "", "#experiences");
      synchronize();
    }
    const suggested = experienceInterests[source?.dataset.interest];
    const choice = choices.find((item) => item.value === suggested);
    if (choice) choice.checked = true;
    const suggestedProgram = source?.dataset.program || (suggested ? "member" : "");
    if (suggestedProgram && program.value !== suggestedProgram) {
      program.value = suggestedProgram;
      updateProgram();
      step = 1;
    }
    wizard.showModal();
    const result = form?.querySelector("[data-wf-location-result]");
    if (form) {
      if (step === 1) showMap(Number(result.dataset.lat ?? NaN), Number(result.dataset.lng ?? NaN));
      showStep(step, false);
    }
    wizard.querySelector(".wf-interest-close").focus({preventScroll:true});
  }

  function clearSuggestions() {
    if (!suggestionBox) return;
    clearTimeout(suggestionTimer);
    pendingSuggestions?.abort();
    suggestions = [];
    suggestionIndex = -1;
    suggestionBox.hidden = true;
    suggestionList.replaceChildren();
    lookup.setAttribute("aria-expanded", "false");
    lookup.removeAttribute("aria-activedescendant");
  }

  async function fetchSuggestions(value) {
    const request = new AbortController();
    pendingSuggestions = request;
    try {
      const response = await fetch(form.getAttribute("action"), {
        method: "POST", credentials: "same-origin", signal: request.signal,
        body: new URLSearchParams({action: "suggest_location", _token: form.elements._token.value, location: value}),
      });
      const data = response.ok ? await response.json() : {};
      if (request.signal.aborted || !wizard.open || step !== 1 || document.activeElement !== lookup || lookup.value.trim() !== value
        || !Array.isArray(data.suggestions) || !data.suggestions.length) return;
      suggestions = data.suggestions.slice(0, 5);
      suggestionIndex = -1;
      suggestionList.replaceChildren(...suggestions.map((entry, index) => {
        const option = document.createElement("li");
        option.id = `wf-location-option-${index}`;
        option.dataset.option = String(index);
        option.setAttribute("role", "option");
        option.setAttribute("aria-selected", "false");
        option.textContent = entry.label;
        return option;
      }));
      suggestionBox.querySelector("[data-wf-suggestions-attribution]").hidden = !suggestions.some(entry => entry.google);
      suggestionBox.hidden = false;
      lookup.setAttribute("aria-expanded", "true");
    } catch { /* Manual verification is always available. */ }
  }

  function selectSuggestion(index) {
    const selected = suggestions[index];
    if (!selected) return;
    lookup.value = selected.value;
    verifyLocation();
  }

  function highlightSuggestion(delta) {
    if (!suggestions.length) return;
    suggestionIndex = suggestionIndex < 0 && delta < 0 ? suggestions.length - 1
      : (suggestionIndex + delta + suggestions.length) % suggestions.length;
    [...suggestionList.children].forEach((item, index) => item.setAttribute("aria-selected", String(index === suggestionIndex)));
    lookup.setAttribute("aria-activedescendant", suggestionList.children[suggestionIndex].id);
  }

  async function verifyLocation() {
    clearSuggestions();
    if (!lookup.value.trim()) {
      showError("Enter an address, city or ZIP code.");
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
      const {city, county, lat, lng, google} = data.location;
      proof.value = data.proof;
      lookup.value = city;
      form.querySelector("[data-wf-location-label]").textContent = `${city} · ${county} County`;
      form.querySelector("[data-wf-location-caption]").textContent = "You’re in the club’s area.";
      form.querySelector("[data-wf-location-attribution]").hidden = !google;
      showMap(lat, lng);
      updateProgram();
      if (!program.value) showError("Choose Member or Sponsor to continue.");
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
    if (event.target === wizard && !form.elements.app) {
      const rect = wizard.getBoundingClientRect();
      if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) wizard.close();
    }
  });
  wizard?.addEventListener("close", () => {
    clearSuggestions();
    if (form.elements.app) {
      location.assign("/club/index.php?view=login");
      return;
    }
    const returnTo = launcher && menu?.hidden && menu.contains(launcher) ? menuToggle : launcher;
    (returnTo || document.querySelector(".hero [data-wf-interest-open]"))?.focus({preventScroll: true});
  });
  invitation?.addEventListener("click", (event) => {
    if (event.target.closest("[data-wf-invitation-start]")) openInterest(null);
    if (event.target.closest("[data-wf-invitation-close]")) invitation.close();
  });
  invitation?.addEventListener("close", () => {
    if (!wizard?.open) document.querySelector(".hero [data-wf-interest-open]")?.focus({preventScroll:true});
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
      form.querySelector("[data-wf-location-label]").textContent = "Service area";
      const result = form.querySelector("[data-wf-location-result]");
      form.querySelector("[data-wf-location-caption]").textContent = result.dataset.coverage;
      form.querySelector("[data-wf-location-attribution]").hidden = true;
      showMap(NaN, NaN);
      showError("");
      clearSuggestions();
      const value = lookup.value.trim();
      if (value.length >= 2) suggestionTimer = setTimeout(() => fetchSuggestions(value), 300);
    });
    lookup.addEventListener("keydown", (event) => {
      if (!suggestionBox.hidden && ["ArrowDown", "ArrowUp"].includes(event.key)) {
        event.preventDefault();
        highlightSuggestion(event.key === "ArrowDown" ? 1 : -1);
      } else if (event.key === "Escape" && !suggestionBox.hidden) {
        event.preventDefault();
        clearSuggestions();
      } else if (event.key === "Enter") {
        event.preventDefault();
        if (suggestionIndex >= 0) selectSuggestion(suggestionIndex);
        else if (!check.disabled) verifyLocation();
      }
    });
    suggestionList.addEventListener("pointerdown", (event) => event.preventDefault());
    suggestionList.addEventListener("click", (event) => {
      const option = event.target.closest("[data-option]");
      if (option) selectSuggestion(Number(option.dataset.option));
    });
    lookup.addEventListener("blur", clearSuggestions);
    updateProgram();
    form.addEventListener("change", (event) => {
      if (event.target.name === "program") updateProgram();
      showError("");
    });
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
        if (step === 2 && !validChoices()) return;
        showStep(step + 1);
      }
    });
    form.addEventListener("submit", (event) => {
      if (step === 3 && proof.value && program.value && form.reportValidity()) return;
      event.preventDefault();
      event.stopPropagation();
      if (step === 3 && (!proof.value || !program.value)) {
        showStep(1);
        showError("Confirm your profile and location again.");
      }
    });
    if (proof.value && program.value && !error.hidden) step = 3;
  }
  addEventListener("hashchange", synchronize);
  synchronize();
  const incoming = new URL(location.href);
  const joinFromPortal = incoming.searchParams.get("join") === "1" && !incoming.searchParams.has("verify");
  if (wizard?.dataset.open === "1" || joinFromPortal || (location.pathname === "/partners/" && location.hash === "#propose")) {
    if (joinFromPortal && !form?.elements.app) {
      incoming.searchParams.delete("join");
      // The fragment points no-script visitors to the interest section.
      if (incoming.hash === "#interest") incoming.hash = "";
      history.replaceState(history.state, "", incoming);
      window.scrollTo({top:0,behavior:"instant"});
    }
    openInterest(null);
  } else if (invitation?.showModal && !location.hash && location.pathname === "/") {
    let offered = false;
    try { offered = sessionStorage.getItem(invitationKey) === "1"; } catch {}
    if (!offered) {
      rememberInvitation();
      invitation.showModal();
      invitation.querySelector("[data-wf-invitation-start]").focus();
    }
  }
})();
