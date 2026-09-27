let openUserId = null;
let openUserName = '';

async function loadConversations() {
    const box = document.getElementById('convos');
    try {
        const data = await API.get('message.php?action=conversations');
        box.innerHTML = data.conversations.length
            ? data.conversations.map(c => `
                <div class="convo ${c.user.user_id === openUserId ? 'active' : ''}" data-user="${c.user.user_id}" data-name="${escapeHtml(c.user.user_name + ' ' + c.user.user_surname)}">
                    <span class="avatar"><img src="${avatarUrl(c.user, 76)}" alt=""></span>
                    <div class="info">
                        <div class="n">${escapeHtml(c.user.user_name + ' ' + c.user.user_surname)}</div>
                        <div class="l">${escapeHtml(c.last_message || '(mesaj yok)')}</div>
                    </div>
                    ${c.unread > 0 ? '<span class="unread-dot" title="' + c.unread + ' okunmamış"></span>' : ''}
                </div>`).join('')
            : '<div class="empty" style="padding:16px;">Henüz mesajınız yok.<br>Yukarıdan bir kullanıcı arayın.</div>';
    } catch (e) {
        box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`;
    }
}

async function openThread(userId, name) {
    openUserId = userId;
    openUserName = name;
    const thread = document.getElementById('thread');
    thread.innerHTML = `
        <div class="thread-head">
            <span class="avatar" style="width:34px;height:34px;"><img src="${avatarUrl({ user_id: userId, profile_photo: 'u' + userId, user_name: name.split(' ')[0], user_surname: name.split(' ')[1] || '' }, 64)}" alt=""></span>
            ${escapeHtml(name)}
        </div>
        <div class="thread-body" id="thread-body"><div class="loading"><div class="spinner"></div></div></div>
        <div class="thread-foot">
            <input class="input" id="msg-input" placeholder="Mesajınızı yazın..." maxlength="2000">
            <button class="btn btn-primary" id="btn-send">Gönder</button>
        </div>`;

    try {
        const data = await API.get('message.php?action=messages&other_id=' + userId);
        const body = document.getElementById('thread-body');
        if (!data.messages.length) {
            body.innerHTML = '<div class="empty">Henüz mesaj yok. Selamla 🌊</div>';
        } else {
            body.innerHTML = data.messages.map(m => `
                <div class="bubble ${m.sender_id === currentUser.user_id ? 'mine' : 'theirs'}">
                    ${escapeHtml(m.message_text)}
                    <span class="time">${fmtDate(m.sent_at)}</span>
                </div>`).join('');
        }
        body.scrollTop = body.scrollHeight;
    } catch (e) {
        document.getElementById('thread-body').innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`;
    }
    loadConversations();
    if (currentUser) refreshUnread();
}

async function sendMessage() {
    const input = document.getElementById('msg-input');
    const text = input.value.trim();
    if (!text || !openUserId) return;
    try {
        await API.post('message.php?action=send', { receiver_id: openUserId, message_text: text });
        input.value = '';
        openThread(openUserId, openUserName);
    } catch (e) {
        showToast(e.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(async () => {
        if (!requireLogin()) return;
        await loadConversations();

        document.getElementById('convos').addEventListener('click', (e) => {
            const convo = e.target.closest('.convo');
            if (convo) openThread(parseInt(convo.dataset.user, 10), convo.dataset.name);
        });

        document.getElementById('thread').addEventListener('click', (e) => {
            if (e.target.id === 'btn-send') sendMessage();
        });

        document.getElementById('thread').addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.id === 'msg-input') sendMessage();
        });

        const search = document.getElementById('user-search');
        const results = document.getElementById('search-results');
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            const q = search.value.trim();
            if (!q) { results.innerHTML = ''; return; }
            timer = setTimeout(async () => {
                try {
                    const data = await API.get(withQuery('user.php?action=search', { q }));
                    results.innerHTML = data.users.map(u => `
                        <div class="convo" data-user="${u.user_id}" data-name="${escapeHtml(u.user_name + ' ' + u.user_surname)}">
                            <span class="avatar"><img src="${avatarUrl(u, 76)}" alt=""></span>
                            <div class="info"><div class="n">${escapeHtml(u.user_name + ' ' + u.user_surname)}</div></div>
                            <span class="unread-dot" style="background:var(--accent);"></span>
                        </div>`).join('');
                } catch (e) { /* yoksay */ }
            }, 300);
        });

        results.addEventListener('click', (e) => {
            const convo = e.target.closest('.convo');
            if (convo) {
                openThread(parseInt(convo.dataset.user, 10), convo.dataset.name);
                results.innerHTML = '';
                search.value = '';
            }
        });
    });
});