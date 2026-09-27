/* Ortak oturum / gezinme çubuğu yardımcıları */
let currentUser = null;

const TYPE_LABELS = { movie: 'Film', series: 'Dizi', anime: 'Anime' };
const TYPE_CLASS = { movie: 'type-movie', series: 'type-series', anime: 'type-anime' };

function initialsOf(user) {
    const a = (user.user_name || '').trim();
    const b = (user.user_surname || '').trim();
    let s = '';
    if (a) s += a[0];
    if (b) s += b[0];
    return s.toLocaleUpperCase('tr') || 'U';
}

function coverUrl(seed, title, type, w = 320, h = 460) {
    return COVER_BASE + qs({ t: 'content', seed, title, type, w, h });
}

function itemImg(c, w = 380, h = 560) {
    if (c && c.poster_path) return c.poster_path;
    return coverUrl(c.cover_image, c.title, c.type, w, h);
}

function avatarUrl(user, size = 96) {
    return COVER_BASE + qs({
        t: 'avatar',
        seed: user.profile_photo || 'u' + (user.user_id || 0),
        text: initialsOf(user),
        w: size, h: size,
    });
}

function typeBadge(type) {
    return `<span class="type-badge ${TYPE_CLASS[type] || 'type-movie'}">${TYPE_LABELS[type] || type}</span>`;
}

function ratingHTML(avg, count) {
    if (avg === null || avg === undefined) {
        return `<span class="rating muted"><span class="star">★</span> Puan yok</span>`;
    }
    return `<span class="rating"><span class="star">★</span> ${avg} <span class="muted">/ 10${count ? ` (${count})` : ''}</span></span>`;
}

function fmtDate(datetime) {
    if (!datetime) return '';
    const d = new Date(datetime);
    if (isNaN(d)) return datetime;
    return d.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' }) + ' ' +
        d.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
}

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
}

function showToast(message, type = 'info') {
    let box = document.querySelector('.toasts');
    if (!box) {
        box = document.createElement('div');
        box.className = 'toasts';
        document.body.appendChild(box);
    }
    const el = document.createElement('div');
    el.className = 'toast ' + (type === 'error' ? 'error' : type === 'success' ? 'success' : '');
    el.textContent = message;
    box.appendChild(el);
    setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 0.3s';
        setTimeout(() => el.remove(), 320);
    }, 3200);
}

async function loadUser() {
    try {
        const data = await API.get('auth.php?action=me');
        currentUser = data.user;
    } catch (e) {
        currentUser = null;
    }
    return currentUser;
}

function currentPageName() {
    return (location.pathname.split('/').pop() || 'index.html');
}

function renderNavbar() {
    const root = document.getElementById('navbar-root');
    if (!root) return;
    const page = currentPageName();
    const link = (href, id, text, needAuth) => {
        if (needAuth && !currentUser) return '';
        const active = page === href ? ' active' : '';
        return `<a href="${href}" class="nav-item${active}" data-nav="${id}">${text}</a>`;
    };

    let right;
    if (currentUser) {
        right = `
            <a href="messages.html" class="btn btn-sm">Mesajlar</a>
            <a href="profile.html?u=${currentUser.user_id}" class="nav-avatar" title="${escapeHtml(currentUser.user_name + ' ' + currentUser.user_surname)}">
                <img src="${avatarUrl(currentUser, 76)}" alt="avatar">
            </a>
            <a href="profile.html?u=${currentUser.user_id}&tab=notifications" class="bell" title="Bildirimler">
                🔔<span class="badge hidden" id="notif-badge">0</span>
            </a>`;
    } else {
        right = `
            <a href="login.html" class="btn btn-sm">Giriş Yap</a>
            <a href="register.html" class="btn btn-sm btn-primary">Kayıt Ol</a>`;
    }

    root.innerHTML = `
        <nav class="navbar">
            <div class="navbar-inner">
                <a href="index.html" class="logo">MY<span class="dot">SORT</span></a>
                <div class="nav-links">
                    ${link('index.html', 'discover', 'Keşfet')}
                    ${link('lists.html', 'lists', 'Listeler')}
                    ${link('mylist.html', 'mylists', 'Listelerim', true)}
                    ${currentUser && currentUser.is_admin ? link('admin.html', 'admin', 'Yönetim') : ''}
                </div>
                <div class="nav-right">${right}</div>
            </div>
        </nav>`;
}

async function refreshUnread() {
    if (!currentUser) return;
    try {
        const data = await API.get('notification.php?action=unread');
        const badge = document.getElementById('notif-badge');
        if (badge) {
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
    } catch (e) {
        /* yoksay */
    }
}

async function initLayout(callback) {
    await loadUser();
    renderNavbar();
    if (currentUser) refreshUnread();
    if (callback) callback();
}

function requireLogin(redirect = 'login.html') {
    if (!currentUser) {
        location.href = redirect + '?next=' + encodeURIComponent(location.pathname + location.search);
        return false;
    }
    return true;
}