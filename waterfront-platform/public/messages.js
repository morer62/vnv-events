(() => {
  const root = document.querySelector("[data-wf-chat]");
  if (!root) return;
  root.querySelector("[data-wf-chat-search]")?.addEventListener("input", (event) => {
    const term = event.target.value.trim().toLocaleLowerCase();
    root.querySelectorAll("[data-wf-chat-card]").forEach((card) => {
      card.classList.toggle("chat-hidden", !card.dataset.name.toLocaleLowerCase().includes(term));
    });
  });
  const feed = root.querySelector("[data-wf-chat-feed]");
  if (!feed) return;
  const older = feed.querySelector("[data-wf-chat-older]");
  const csrf = root.querySelector('input[name="csrf"]')?.value;
  const send = root.querySelector('.chat-compose-inner button');
  const compose = send?.closest("form");
  const input = compose?.querySelector('[name="message"]');
  const status = compose?.querySelector("[data-wf-send-status]");
  const peer = feed.dataset.peer;
  const url = new URL(window.location.href);
  url.search = new URLSearchParams({view:"chat-feed", member:peer});
  let latest = feed.dataset.latest;
  let read = "";
  let timer;
  const bottom = () => feed.scrollTop = feed.scrollHeight;
  bottom();
  const handset = window.matchMedia("(max-width: 940px)");
  const fit = () => {
    const v=window.visualViewport;
    if (!handset.matches || !v) { root.style.removeProperty("--wf-chat-visible"); return; }
    const top=Math.max(0,root.getBoundingClientRect().top-v.offsetTop);
    root.style.setProperty("--wf-chat-visible", Math.max(240, Math.round(v.height-top-10))+"px");
  };
  window.visualViewport?.addEventListener("resize",fit);
  window.visualViewport?.addEventListener("scroll",fit);
  handset.addEventListener?.("change",fit);
  fit();

  function bubble(message) {
    const box = document.createElement("article");
    box.className = "chat-bubble " + (message.mine ? "me" : "them");
    box.dataset.chatId = message.id;
    if (message.photo && /^[a-f0-9]{32}$/.test(message.photo.event) && /^[a-f0-9]{32}$/.test(message.photo.id)) {
      const link = document.createElement("a");
      link.className = "wf-chat-photo";
      link.href = "?view=memories&experience=" + message.photo.event + "#event-photo-" + message.photo.id;
      link.textContent = "Reply to an event photo";
      box.append(link);
    }
    for (const [name,text] of [["chat-message-text",message.text],["timestamp",message.time]]) {
      const element = document.createElement("div");
      element.className = name;
      element.textContent = text;
      box.append(element);
    }
    return box;
  }

  function update(thread, forceBottom=false) {
    if (thread.latest === latest) return;
    const pinned = forceBottom || feed.scrollHeight - feed.clientHeight - feed.scrollTop < 80;
    const old = [...feed.querySelectorAll("[data-chat-id]")];
    const currentIds = new Set(thread.messages.map(message=>message.id));
    const oldIds = new Set(old.map(node=>node.dataset.chatId));
    old.forEach(node=>{ if (!currentIds.has(node.dataset.chatId)) node.remove(); });
    feed.querySelector("[data-wf-chat-empty]")?.remove();
    for (const message of thread.messages) if (!oldIds.has(message.id)) feed.append(bubble(message));
    if (pinned) bottom();
    latest = thread.latest;
    const active=root.querySelector(".chat-card.active .chat-name");
    const recent=thread.messages.at(-1);
    if (active && recent) {
      let preview=active.parentElement.querySelector(".chat-preview");
      if (!preview) { preview=document.createElement("div"); preview.className="chat-preview"; active.after(preview); }
      preview.textContent=recent.text.length>72?recent.text.slice(0,71)+"…":recent.text;
    }
    if (older) {
      const link = new URL(window.location.href);
      link.searchParams.set("before",thread.older);
      older.href = link;
      older.hidden = !thread.older;
    }
  }

  let sending = false;
  compose?.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (sending) return;
    sending = true;
    send.disabled = true;
    status.hidden = true;
    const body = new URLSearchParams(new FormData(compose));
    try {
      const result = await fetch(url,{method:"POST",credentials:"same-origin",body});
      const data = await result.json();
      if (!result.ok) throw new Error(data.message || "This message could not be sent.");
      update(data,true);
      if (input.value === body.get("message")) input.value = "";
      compose.querySelector('[name="photo_id"]')?.remove();
      root.querySelector(".wf-chat-reply-note")?.remove();
      if (body.has("photo_id")) {
        const clean = new URL(window.location.href);
        clean.searchParams.delete("photo_id");
        window.history.replaceState(null,"",clean);
      }
      input.focus({preventScroll:true});
    } catch (error) {
      status.textContent = error.message || "Could not confirm delivery. Check the conversation before retrying.";
      status.hidden = false;
    } finally {
      send.disabled = false;
      sending = false;
    }
  });

  async function refresh() {
    if (!document.hidden && feed.isConnected && !sending) {
      try {
        const response = await fetch(url, {cache:"no-store",credentials:"same-origin"});
        if ([401,403,404].includes(response.status)) {
          for (const element of feed.querySelectorAll("article,a,[data-wf-chat-empty]")) element.remove();
          feed.textContent = "This conversation is no longer available.";
          if (send) send.disabled = true;
          return;
        }
        if (!response.ok) throw new Error("Chat refresh failed");
        const thread = await response.json();
        if (sending) { timer=window.setTimeout(refresh,5000); return; }
        update(thread);
        if (!document.hidden && latest && latest !== read && csrf && feed.scrollHeight - feed.clientHeight - feed.scrollTop < 80) {
          const response = await fetch(url,{method:"POST",credentials:"same-origin",
            body:new URLSearchParams({csrf,member:peer,latest})});
          if (response.ok) {
            read = latest;
            root.querySelector(".chat-card.active .chat-count")?.remove();
          }
        }
      } catch { /* Leave the current view usable; the next visible refresh can retry. */ }
    }
    timer = window.setTimeout(refresh,5000);
  }
  window.addEventListener("pagehide",() => window.clearTimeout(timer),{once:true});
  refresh();
})();
