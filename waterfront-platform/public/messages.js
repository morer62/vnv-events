(() => {
  const root = document.querySelector("[data-wf-chat]");
  if (!root) return;
  const search=root.querySelector("[data-wf-chat-search]");
  const list=root.querySelector("[data-chat-list]");
  const contacts=root.querySelector("[data-chat-contacts]");
  const empty=root.querySelector("[data-wf-chat-inbox-empty]");
  const noResults=root.querySelector("[data-wf-chat-no-results]");
  function filter() {
    const term = search?.value.trim().toLocaleLowerCase() || "";
    let visible=0;
    root.querySelectorAll("[data-wf-chat-card]").forEach((card) => {
      const show=card.dataset.searchText.toLocaleLowerCase().includes(term);
      card.classList.toggle("chat-hidden", !show);
      if (show) visible++;
    });
    if (noResults) noResults.hidden = !term || !!visible;
  }
  search?.addEventListener("input",filter);
  const feed = root.querySelector("[data-wf-chat-feed]");
  if (root.classList.contains("is-inbox") && !root.hasAttribute("data-club-chat")) {
    let previous="";
    let inboxTimer;
    const api=new URL(window.location.href);
    api.search="?view=chat-inbox";
    function element(tag,className,text) {
      const el=document.createElement(tag);
      el.className=className;
      if (text) el.textContent=text;
      return el;
    }
    function conversation(person) {
      const link=element("a",person.has_messages?"chat-card thread":"chat-card contact");
      link.href="?view=messages&member="+person.id;
      link.dataset.wfChatCard="";
      link.dataset.searchText=[person.name,person.company,person.preview].filter(Boolean).join(" ");
      link.dataset.person=person.id;
      link.dataset.unread=person.unread;
      const avatar=element("div","chat-avatar");
      avatar.setAttribute("aria-hidden","true");
      if (person.avatar) {
        const img=element("img","");img.src="?view=profile-photo&id="+person.id+"&slot=0";img.alt="";avatar.append(img);
      } else avatar.textContent=person.name.trim().split(/\s+/u).slice(0,2).map(word=>Array.from(word)[0]).join("").toLocaleUpperCase();
      const copy=element("div","");
      copy.append(element("div","chat-name",person.name));
      if (person.company) copy.append(element("div","chat-company",person.company));
      if (person.preview) copy.append(element("div","chat-preview",person.preview));
      link.append(avatar,copy);
      if (!person.has_messages) {
        const plus=element("span","chat-plus","+");
        plus.setAttribute("aria-hidden","true");
        link.append(plus);
      } else if (person.unread>0) {
        const badge=element("span","chat-count",String(person.unread));
        badge.setAttribute("aria-label",person.unread+" unread");link.append(badge);
      }
      return link;
    }
    async function reloadInbox() {
      if (!document.hidden && list.isConnected && !document.activeElement.closest("[data-wf-chat-card]")) {
        try {
          const response=await fetch(api,{credentials:"same-origin",cache:"no-store"});
          if ([401,403,404].includes(response.status)) {
            list.replaceChildren(empty); contacts.replaceChildren(); empty.textContent="Private messages are unavailable."; empty.hidden=false;
            if(search) search.closest(".chat-search-wrap").hidden=true;
            return;
          }
          if (response.ok) {
            const data=await response.json();
            const people=data.conversations.filter(person=>/^[a-f0-9]{32}$/.test(person.id));
            const signature=JSON.stringify(people);
            if (signature!==previous && !document.activeElement.closest("[data-wf-chat-card]")) {
              previous=signature;
              const threads=people.filter(person=>person.has_messages);
              const available=people.filter(person=>!person.has_messages);
              list.replaceChildren(empty,...threads.map(conversation));
              empty.hidden=!!threads.length;
              contacts.replaceChildren(...available.map(conversation));
              contacts.hidden=contacts.previousElementSibling.hidden=!available.length;
              filter();
            }
          }
        } catch { /* Links and search stay available if the network stalls. */ }
      }
      inboxTimer=window.setTimeout(reloadInbox,15000);
    }
    inboxTimer=window.setTimeout(reloadInbox,15000);
    window.addEventListener("pagehide",()=>window.clearTimeout(inboxTimer),{once:true});
  }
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
    if (!message.mine) {
      const sender = document.createElement("div");
      sender.className = "sender-info";
      sender.textContent = root.querySelector(".chat-topbar h3").textContent;
      box.append(sender);
    }
    if (message.photo && /^[a-f0-9]{32}$/.test(message.photo.event) && /^[a-f0-9]{32}$/.test(message.photo.id)) {
      const link = document.createElement("a");
      link.className = "wf-chat-reference";
      link.href = message.photo.post ? "?view=memories&post=" + message.photo.id
        : "?view=memories&experience=" + message.photo.event + "#event-photo-" + message.photo.id;
      link.textContent = "Reply to an event photo";
      box.append(link);
    } else if (message.experience && /^[a-f0-9]{32}$/.test(message.experience.id)) {
      const link = document.createElement("a");
      link.className = "wf-chat-reference";
      link.href = "?view=experiences&details=" + message.experience.id + "#discover-details";
      link.textContent = message.experience.title;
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
    if (thread.latest === latest) {
      for (const message of thread.messages) {
        if (!message.photo && !message.experience) {
          feed.querySelector('[data-chat-id="'+message.id+'"] .wf-chat-reference')?.remove();
        }
      }
      return;
    }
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
      const card = active.closest(".chat-card");
      card.classList.replace("contact","thread");
      card.querySelector(".chat-plus")?.remove();
      if (card.parentElement === contacts) {
        list.prepend(card);
        empty.hidden = true;
        contacts.hidden = contacts.previousElementSibling.hidden = !contacts.childElementCount;
      }
      let preview=active.parentElement.querySelector(".chat-preview");
      if (!preview) { preview=document.createElement("div"); preview.className="chat-preview"; active.after(preview); }
      preview.textContent=recent.text.length>72?recent.text.slice(0,71)+"…":recent.text;
      card.dataset.searchText = active.parentElement.textContent;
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
    send.textContent = "Sending...";
    status.hidden = true;
    const body = new URLSearchParams(new FormData(compose));
    try {
      const result = await fetch(url,{method:"POST",credentials:"same-origin",body});
      const data = await result.json();
      if (!result.ok) throw new Error(data.message || "This message could not be sent.");
      update(data,true);
      if (input.value === body.get("message")) input.value = "";
      if (body.has("photo_id") || body.has("experience")) {
        compose.querySelector('[name="photo_id"],[name="experience"]')?.remove();
        root.querySelector("[data-draft-reference]")?.remove();
        const clean = new URL(window.location.href);
        clean.searchParams.delete("photo_id");
        clean.searchParams.delete("experience");
        window.history.replaceState(null,"",clean);
      }
      input.focus({preventScroll:true});
    } catch (error) {
      status.textContent = error.message || "Could not confirm delivery. Check the conversation before retrying.";
      status.hidden = false;
    } finally {
      send.disabled = false;
      send.textContent = "Send";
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
