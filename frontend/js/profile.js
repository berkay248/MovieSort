let profileUserId = parseInt(new URLSearchParams(location.search).get('u') || '0', 10);
let profileData = null;
let activeTab = new URLSearchParams(location.search).get('tab') || 'lists';

const NOTIF_TEXT = {
    follow_request: 'sana takip isteği gönderdi.',
    follow_approved: 'takip isteğini onayladı.',
    follow_rejected: 'takip isteğini reddetti.',
    review: 'bir yapıma yorum yaptı. Göz atmak isteyebilirsin 🎬',
};

async function loadProfile() {
    const head = document.getElementById('profile-head');
    try {
        if (!profileUserId) {
            if (!currentUser) { location.href = 'login.html'; return; }
            profileUserId = currentUser.user_id;
        }
        const data = await API.get('user.php?action=get&user_id=' + profileUserId);
        profileData = data;
        const u = data.user;
        document.title = u.user_name + ' ' + u.user_surname + ' | MySort';

        let actions = '';
        if (data.is_me) {
            actions = `<button class="btn btn-sm" id="btn-logout">Çıkış Yap</button>`;
        } else if (data.follow_relation) {
            const rel = data.follow_relation;
            if (rel.is_me_following) {
                if (rel.status === 'approved') {
                    actions = `<button class="btn btn-sm" id="btn-unfollow">Takibi Bırak</button>`;
                } else if (rel.status === 'pending') {
                    actions = `<button class="btn btn-sm" id="btn-unfollow">İstek Gönderildi (iptal et)</button>`;
                }
            } else if (rel.status === 'pending') {
                actions = `<button class="btn btn-sm btn-primary" data-respond="approved" data-follow="${rel.follow_id}">Onayla</button>
                           <button class="btn btn-sm btn-danger" data-respond="rejected" data-follow="${rel.follow_id}">Reddet</button>`;
            }
        } else {
            actions = `<button class="btn btn-sm btn-primary" id="btn-follow">Takip Et</button>`;
        }

        head.innerHTML = `
            <span class="avatar" style="flex-shrink:0;"><img src="${avatarUrl(u, 190)}" alt=""></span>
            <div>
                <h1>${escapeHtml(u.user_name + ' ' + u.user_surname)}</h1>
                <div style="color:var(--muted);font-size:13.5px;">Katılım: ${fmtDate(u.registration_date)}</div>
                <div class="profile-stats">
                    <span><b>${data.stats.lists}</b> Liste</span>
                    <span><b>${data.stats.followers}</b> Takipçi</span>
                    <span><b>${data.stats.following}</b> Takip</span>
                    <span><b>${data.stats.reviews}</b> Yorum</span>
                </div>
                <div style="display:flex;gap:8px;margin-top:12px;">${actions}</div>
            </div>`;

        renderTabs();
        if (activeTab === 'followrequests') loadFollowRequests();
        else await loadTab(activeTab);
    } catch (e) {
        head.innerHTML = `<div class="alert alert-error">${escapeHtml(e.message)}</div>`;
    }
}

function renderTabs() {
    const tabs = [
        ['lists', 'Listeler'],
        ['reviews', 'Yorumlar'],
        ['activity', 'Etkinlik'],
        ['followers', 'Takipçiler'],
        ['following', 'Takip Edilenler'],
    ];
    if (profileData && profileData.is_me) {
        tabs.push(['notifications', 'Bildirimler']);
        tabs.push(['followrequests', 'Takip İstekleri']);
    }
    const box = document.getElementById('tabs');
    box.innerHTML = tabs.map(([id, label]) => `
        <button class="tab ${activeTab === id ? 'active' : ''}" data-tab="${id}">${label}</button>`).join('');
    box.querySelectorAll('.tab').forEach(t => {
        t.addEventListener('click', () => {
            activeTab = t.dataset.tab;
            renderTabs();
            loadTab(activeTab);
        });
    });
}

async function loadTab(tab) {
    const box = document.getElementById('tab-content');
    box.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

    if (tab === 'lists') {
        try {
            const data = await API.get('list.php?action=public&user_id=' + profileUserId);
            box.innerHTML = data.lists.length
                ? `<div class="list-cards">${data.lists.map(l => `
                      <div class="list-card" onclick="location.href='lists.html'">
                          <h4>${escapeHtml(l.list_name)}</h4>
                          <div class="card-meta"><span>📋 ${l.item_count} içerik</span><span>·</span><span>Halka açık</span></div>
                      </div>`).join('')}</div>`
                : '<div class="empty">Bu kullanıcının halka açık listesi yok.</div>';
        } catch (e) { box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`; }
    }

    if (tab === 'reviews') {
        try {
            const data = await API.get('user.php?action=reviews&user_id=' + profileUserId);
            box.innerHTML = data.reviews.length
                ? `<div class="review-list">${data.reviews.map(r => `
                    <div class="review">
                        <div class="review-head">
                            <img class="thumb" style="width:46px;height:64px;" src="${itemImg(r, 100, 140)}" alt="">
                            <div>
                                <div class="review-user"><a href="content.html?id=${r.content_id}">${escapeHtml(r.title)}</a></div>
                                <div class="review-date">${fmtDate(r.created_at)}</div>
                            </div>
                            <div style="margin-left:auto;">${ratingHTML(r.rating)}</div>
                        </div>
                        ${r.review_text ? `<div class="review-text">${escapeHtml(r.review_text)}</div>` : ''}
                    </div>`).join('')}</div>`
                : '<div class="empty">Henüz yorum yok.</div>';
        } catch (e) { box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`; }
    }

    if (tab === 'activity') {
        try {
            const data = await API.get('activity.php?action=list&user_id=' + profileUserId);
            box.innerHTML = data.activities.length
                ? `<div class="review-list">${data.activities.map(a => `
                    <div class="review">
                        <div class="review-head">
                            <img class="thumb" style="width:46px;height:64px;" src="${itemImg({ cover_image: a.cover_image || '', title: a.title || '', type: a.type || '', poster_path: a.poster_path }, 100, 140)}" alt="">
                            <div>
                                <div class="review-user">${a.action_type === 'review'
                                    ? '<a href="content.html?id=' + a.content_id + '">' + escapeHtml(a.title || '') + '</a> için yorum yaptı'
                                    : '<a href="content.html?id=' + a.content_id + '">' + escapeHtml(a.title || '') + '</a> listesine eklendi'}</div>
                                <div class="review-date">${fmtDate(a.date)}</div>
                            </div>
                        </div>
                    </div>`).join('')}</div>`
                : '<div class="empty">Henüz etkinlik yok.</div>';
        } catch (e) { box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`; }
    }

    if (tab === 'followers' || tab === 'following') {
        const list = tab === 'followers' ? profileData.followers : profileData.following;
        box.innerHTML = list.length
            ? `<div>${list.map(u => `
                <div class="user-row">
                    <span class="avatar"><img src="${avatarUrl(u, 76)}" alt=""></span>
                    <div class="info"><a href="profile.html?u=${u.user_id}">${escapeHtml(u.user_name + ' ' + u.user_surname)}</a></div>
                </div>`).join('')}</div>`
            : `<div class="empty">${tab === 'followers' ? 'Henüz takipçi yok.' : 'Henüz takip edilen kullanıcı yok.'}</div>`;
    }

    if (tab === 'notifications') {
        try {
            const data = await API.get('notification.php?action=list');
            box.innerHTML = data.notifications.length
                ? `<div class="review-list">${data.notifications.map(n => `
                    <div class="review" style="${n.read_status ? 'opacity:0.55;' : ''}">
                        <div class="review-head">
                            ${n.sender
                                ? `<span class="avatar"><img src="${avatarUrl(n.sender, 76)}" alt=""></span>
                                   <div>
                                      <div class="review-user"><a href="profile.html?u=${n.sender.user_id}">${escapeHtml(n.sender.user_name + ' ' + n.sender.user_surname)}</a>
                                          ${NOTIF_TEXT[n.type] || 'bir bildirim gönderdi.'}</div>
                                      <div class="review-date">${fmtDate(n.date)}</div>
                                   </div>`
                                : `<div class="review-user">Sistem bildirimi</div>`}
                        </div>
                    </div>`).join('')}</div>`
                : '<div class="empty">Bildiriminiz yok.</div>';
            if (data.notifications.length) API.post('notification.php?action=markread', { notification_id: 0 });
            refreshUnread();
        } catch (e) { box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`; }
    }

    if (tab === 'followrequests') {
        if (!profileData || !profileData.is_me) return;
        try {
            const data = await API.get('user.php?action=followrequests');
            box.innerHTML = data.requests.length
                ? `<div>${data.requests.map(r => `
                    <div class="user-row">
                        <span class="avatar"><img src="${avatarUrl(r.user, 76)}" alt=""></span>
                        <div class="info">
                            <a href="profile.html?u=${r.user.user_id}">${escapeHtml(r.user.user_name + ' ' + r.user.user_surname)}</a>
                            <div class="review-date">${fmtDate(r.date)}</div>
                        </div>
                        <button class="btn btn-sm btn-primary" data-respond="approved" data-follow="${r.follow_id}">Onayla</button>
                        <button class="btn btn-sm btn-danger" data-respond="rejected" data-follow="${r.follow_id}">Reddet</button>
                    </div>`).join('')}</div>`
                : '<div class="empty">Bekleyen takip isteği yok.</div>';
        } catch (e) { box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`; }
    }
}

async function loadFollowRequests() {
    document.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.dataset.tab === 'followrequests'));
    await loadTab('followrequests');
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(async () => {
        await loadProfile();

        document.body.addEventListener('click', async (e) => {
            if (e.target.id === 'btn-logout') {
                try { await API.post('auth.php?action=logout'); } catch (err) { /* yoksay */ }
                location.href = 'index.html';
                return;
            }

            if (e.target.id === 'btn-follow') {
                try {
                    await API.post('user.php?action=follow', { user_id: profileUserId });
                    showToast('Takip isteği gönderildi.', 'success');
                    await loadProfile();
                } catch (err) { showToast(err.message, 'error'); }
                return;
            }

            if (e.target.id === 'btn-unfollow') {
                try {
                    await API.post('user.php?action=unfollow', { user_id: profileUserId });
                    showToast('Takip bırakıldı.', 'success');
                    await loadProfile();
                } catch (err) { showToast(err.message, 'error'); }
                return;
            }

            const respondBtn = e.target.closest('[data-respond]');
            if (respondBtn) {
                const followId = parseInt(respondBtn.dataset.follow, 10);
                if (!followId) return;
                try {
                    const res = await API.post('user.php?action=respondfollow', {
                        follow_id: followId,
                        status: respondBtn.dataset.respond,
                    });
                    showToast(res.message, 'success');
                    await loadProfile();
                } catch (err) { showToast(err.message, 'error'); }
            }
        });
    });
});