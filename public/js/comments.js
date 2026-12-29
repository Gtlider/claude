// DUALIZM — kompakt Telegram ruhidagi izohlar.
// UI suhbat va javoblarni bevosita sahifada ko'rsatadi; to'liq daraxt dialogda.
// Moderatsiya, server CSRF, pagination va plain-text XSS himoyasi saqlanadi.
const initializedCommentZones = new WeakSet();

// Lazy loader calls this for the zone being viewed/interacted with.
// Importing the module never automatically fetches comment streams.
export function initComments(root) {
  if (!root || initializedCommentZones.has(root)) return;
  initializedCommentZones.add(root);
  const cfg = {
    type: root.dataset.type,
    id: root.dataset.id,
    path: root.dataset.path || '',
    csrf: root.dataset.csrf,
  };
  const stream = root.querySelector('[data-stream]');
  if (!stream) return;
  const empty = root.querySelector('[data-stream-empty]');
  const more = root.querySelector('[data-load-more]');
  const count = root.querySelector('[data-comment-count]');
  const headless = root.hasAttribute('data-headless');
  let dialog = null;
  let dialogGeneration = 0;
  let offset = 0;
  let loading = false;

  const api = {
    stream: async (start, limit = 20) => {
      const query = new URLSearchParams({ type: cfg.type, id: cfg.id, path: cfg.path, offset: start, limit });
      const response = await fetch('/comments/stream?' + query.toString(), { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('Izohlar API: ' + response.status);
      return response.json();
    },
    tree: async (id) => {
      const response = await fetch('/comments/tree?id=' + encodeURIComponent(id), { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('Izoh ipi: ' + response.status);
      return response.json();
    },
    create: async (data) => {
      const body = new URLSearchParams({ _csrf: cfg.csrf, type: cfg.type, id: cfg.id, path: cfg.path, ...data });
      const response = await fetch('/comments', {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'fetch' },
        body,
      });
      return response.json();
    },
  };

  function el(tag, className, content) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (content !== undefined) node.textContent = String(content);
    return node;
  }
  function action(label, handler, className = 'comment-text-action') {
    const button = el('button', className, label);
    button.type = 'button';
    button.addEventListener('click', handler);
    return button;
  }
  function date(iso) {
    if (!iso) return '';
    const parsed = new Date(iso);
    if (Number.isNaN(parsed.getTime())) return '';
    return parsed.toLocaleDateString('uz-UZ', { day: '2-digit', month: 'short' });
  }
  function messageContent(message, parent) {
    const body = String(message || '');
    // Belgilab izoh qoldirilgan jumla asl matndan ajratiladi.
    const quote = body.match(/^“([\s\S]{1,300}?)”\s*\n\n([\s\S]+)$/);
    if (quote) parent.appendChild(el('blockquote', 'comment-message-quote', quote[1]));
    parent.appendChild(el('p', 'comment-message-text', quote ? quote[2] : body));
  }

  // Bitta xabar: avatar, muallif, sana, matn. Barcha foydalanuvchi
  // matnlari textContent orqali chiqariladi, hech qanday HTML ishlamaydi.
  function message(c, { reply = false, depth = 0 } = {}) {
    const row = el('div', 'comment-chat-message' + (reply ? ' is-reply' : ' is-root'));
    row.style.setProperty('--comment-depth', Math.min(depth, 3));
    const avatar = el('span', 'comment-avatar' + (reply ? ' is-small' : ''), Array.from((c.name || '?').trim())[0]?.toUpperCase() || '?');
    avatar.setAttribute('aria-hidden', 'true');
    const bubble = el('div', 'comment-bubble');
    const meta = el('div', 'comment-message-meta');
    meta.append(el('strong', 'comment-author', c.name || 'Mehmon'));
    const time = el('time', 'comment-timestamp', date(c.created_at));
    if (c.created_at) time.dateTime = c.created_at;
    meta.append(time);
    const content = el('div', 'comment-message-content');
    messageContent(c.description, content);
    bubble.append(meta, content);
    row.append(avatar, bubble);
    return { row, bubble };
  }

  function composer(parentId, quote = '') {
    const form = el('form', 'comment-form comment-chat-composer');
    const label = el('span', 'comment-composer-label', parentId ? 'Javobingiz' : 'Yangi fikr');
    const name = document.createElement('input');
    name.className = 'comment-form-name';
    name.placeholder = 'Ismingiz';
    name.setAttribute('aria-label', 'Ismingiz');
    name.maxLength = 80;
    name.required = true;
    const description = document.createElement('textarea');
    description.placeholder = parentId ? 'Javobingizni yozing…' : 'Fikringizni yozing…';
    description.setAttribute('aria-label', description.placeholder);
    description.maxLength = 2000 - (quote ? quote.length + 4 : 0);
    description.rows = 2;
    description.required = true;
    const website = document.createElement('input');
    website.name = 'website';
    website.tabIndex = -1;
    website.autocomplete = 'off';
    website.setAttribute('aria-hidden', 'true');
    website.className = 'comment-hp';
    const footer = el('div', 'comment-composer-footer');
    const status = el('span', 'comment-form-msg');
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    const send = el('button', 'btn btn-primary comment-send', 'Yuborish ↗');
    send.type = 'submit';
    footer.append(status, send);
    form.append(label, name, description, website, footer);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (send.disabled) return;
      send.disabled = true;
      status.textContent = 'Yuborilmoqda…';
      try {
        const payload = {
          parent_id: parentId || '',
          name: name.value,
          description: quote ? '“' + quote + '”\n\n' + description.value : description.value,
          website: website.value,
        };
        const result = await api.create(payload);
        if (!result?.ok) {
          status.textContent = result?.error || 'Izohni yuborib bo‘lmadi.';
          send.disabled = false;
          return;
        }
        // Pending izohlar moderator tasdiqlamaguncha public oqimga chiqmaydi.
        form.reset();
        status.textContent = 'Moderatsiyaga yuborildi ✓';
        label.textContent = 'Rahmat! Izohingiz tasdiqlangach ko‘rinadi.';
      } catch (error) {
        status.textContent = 'Tarmoq xatosi. Qayta urinib ko‘ring.';
        send.disabled = false;
      }
    });
    return form;
  }

  function showReply(host, parentId) {
    const existing = host.querySelector(':scope > .comment-chat-composer');
    if (existing) {
      existing.remove();
      return;
    }
    const form = composer(parentId);
    host.appendChild(form);
    form.querySelector('input')?.focus();
  }

  function previewCard(c) {
    const card = el('article', 'comment-thread-preview');
    card.setAttribute('role', 'listitem');
    const main = message(c);
    card.appendChild(main.row);

    const replies = Array.isArray(c.preview_replies) ? c.preview_replies : [];
    if (replies.length) {
      const list = el('div', 'comment-inline-replies');
      for (const item of replies) list.appendChild(message(item, { reply: true }).row);
      card.appendChild(list);
    }

    const actions = el('div', 'comment-thread-actions');
    actions.append(
      action('↩ Javob berish', () => showReply(card, c.id)),
      action(c.reply_count > 0 ? 'Suhbatni ochish · ' + c.reply_count + ' javob ↗' : 'Suhbatni ochish ↗',
        () => openTree(c.id), 'comment-text-action comment-thread-open'),
    );
    card.appendChild(actions);
    return card;
  }

  async function loadStream() {
    if (loading) return;
    loading = true;
    if (more) more.disabled = true;
    try {
      const data = await api.stream(offset, 4);
      const roots = data.roots || [];
      const total = Number(data.total) || 0;
      if (count) count.textContent = total ? total + ' mavzu' : '';
      root.dispatchEvent(new CustomEvent('comments:count', { detail: { total } }));
      if (empty) empty.hidden = total > 0;
      if (offset === 0 && total === 0 && empty) empty.textContent = 'Hozircha suhbat yo‘q. Birinchi fikrni siz yozing.';
      for (const c of roots) stream.appendChild(previewCard(c));
      offset += roots.length;
      if (more) more.hidden = !data.hasMore;
    } catch (error) {
      console.error('Izohlarni yuklash xatosi:', error);
      if (offset === 0 && empty) {
        empty.hidden = false;
        empty.textContent = 'Izohlarni yuklab bo‘lmadi. Qayta urinib ko‘ring.';
      }
      if (more) {
        more.hidden = false;
        more.textContent = 'Qayta urinish ↻';
      }
    } finally {
      loading = false;
      if (more) more.disabled = false;
    }
  }

  function ensureDialog() {
    if (dialog) return dialog;
    dialog = el('dialog', 'comments-dialog comments-chat-dialog');
    dialog.setAttribute('aria-label', 'Izohlar');
    const close = action('✕', () => dialog.close(), 'comments-dialog-close');
    close.setAttribute('aria-label', 'Yopish');
    const body = el('div', 'comments-dialog-body');
    body.dataset.body = '';
    dialog.append(close, body);
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close();
    });
    document.body.appendChild(dialog);
    return dialog;
  }
  function openDialog(render) {
    dialogGeneration++;
    const modal = ensureDialog();
    const body = modal.querySelector('[data-body]');
    body.replaceChildren();
    render(body);
    if (!modal.open) modal.showModal();
  }

  function threadNode(c, depth, parentName = '') {
    const wrapper = el('div', 'comment-node');
    const msg = message(c, { reply: depth > 0, depth });
    if (parentName && depth > 1) {
      msg.bubble.insertBefore(el('span', 'comment-reply-context', '↳ ' + parentName), msg.bubble.firstChild);
    }
    wrapper.appendChild(msg.row);
    const actions = el('div', 'comment-node-actions');
    actions.append(action('↩ Javob berish', () => showReply(wrapper, c.id)));
    wrapper.appendChild(actions);
    return wrapper;
  }

  function openTree(rootId) {
    openDialog((body) => {
      body.appendChild(el('h3', 'comments-dialog-title', 'Suhbat'));
      const list = el('div', 'comment-conversation');
      const loadingNote = el('p', 'comment-dialog-loading', 'Suhbat yuklanmoqda…');
      body.append(list, loadingNote);
      const generation = dialogGeneration;
      api.tree(rootId).then((data) => {
        if (generation !== dialogGeneration || !dialog?.open) return;
        loadingNote.remove();
        if (!data?.tree) {
          list.appendChild(el('p', 'comment-dialog-loading', 'Izoh topilmadi.'));
          return;
        }
        const visit = (node, depth, parentName = '') => {
          list.appendChild(threadNode(node, depth, parentName));
          (node.children || []).forEach((child) => visit(child, depth + 1, node.name));
        };
        visit(data.tree, 0);
      }).catch(() => {
        if (generation === dialogGeneration) loadingNote.textContent = 'Suhbatni ochib bo‘lmadi.';
      });
    });
  }

  function openAll() {
    openDialog((body) => {
      body.appendChild(el('h3', 'comments-dialog-title', 'Barcha suhbatlar'));
      const newButton = action('+ Yangi fikr', () => openNewComposer(), 'btn btn-primary comments-dialog-new');
      const list = el('div', 'comments-all-list');
      const moreButton = action('Yana yuklash ↓', page, 'comments-load-more');
      let nextOffset = 0;
      let inFlight = false;
      const generation = dialogGeneration;
      body.append(newButton, list, moreButton);
      async function page() {
        if (inFlight) return;
        inFlight = true;
        moreButton.disabled = true;
        try {
          const data = await api.stream(nextOffset, 20);
          if (generation !== dialogGeneration) return;
          for (const c of data.roots || []) {
            const row = el('button', 'comments-all-row');
            row.type = 'button';
            row.append(el('strong', '', c.name), el('span', '', c.description));
            if (c.reply_count) row.append(el('em', '', c.reply_count + ' javob'));
            row.addEventListener('click', () => openTree(c.id));
            list.appendChild(row);
          }
          nextOffset += (data.roots || []).length;
          moreButton.hidden = !data.hasMore;
        } catch {
          moreButton.textContent = 'Qayta urinish ↻';
        } finally {
          inFlight = false;
          moreButton.disabled = false;
        }
      }
      page();
    });
  }

  function openNewComposer(quote = '') {
    openDialog((body) => {
      body.appendChild(el('h3', 'comments-dialog-title', 'Fikringizni bildiring'));
      if (quote) body.appendChild(el('blockquote', 'comment-selected-quote', '“' + quote + '”'));
      body.appendChild(composer(null, quote));
    });
    dialog.querySelector('.comment-form-name')?.focus();
  }

  root.addEventListener('comments:compose', (event) => {
    const quote = typeof event.detail?.quote === 'string' ? event.detail.quote.trim().slice(0, 280) : '';
    openNewComposer(quote);
  });
  root.querySelector('[data-seeall]')?.addEventListener('click', openAll);
  root.querySelector('[data-add]')?.addEventListener('click', () => openNewComposer());
  more?.addEventListener('click', loadStream);
  if (!headless) loadStream();
}
