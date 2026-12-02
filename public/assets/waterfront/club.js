(() => {
  const dialogs = [...document.querySelectorAll("dialog[data-slug]")];
  let origin = null;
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
    const choice = event.target.closest("[data-interest]");
    if (choice) {
      const field = document.querySelector("[name=experience]");
      if (field) field.value = choice.dataset.interest;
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
  addEventListener("hashchange", synchronize);
  const params = new URLSearchParams(location.search);
  ["utm_source", "utm_campaign"].forEach((name) => {
    const input = document.querySelector(`[name=${name}]`);
    if (input)
      input.value = (params.get(name) || "")
        .replace(/[^a-zA-Z0-9_.-]/g, "")
        .slice(0, 100);
  });
  synchronize();
})();
