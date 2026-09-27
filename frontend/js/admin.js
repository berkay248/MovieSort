let editingId = null;

function initPage() {
    const body = document.getElementById('admin-body');
    if (!currentUser) {
        body.innerHTML = `
            <div class="auth-wrap">
                <h1>Yönetici Girişi 🔐</h1>
                <p class="sub">Yönetim panelini kullanmak için yönetici hesabıyla giriş yapın.</p>
                <form id="admin-login">
                    <div class="field"><label for="a-email">E-posta</label>
                        <input class="input" id="a-email" type="email" value="admin@mysort.com"></div>
                    <div class="field"><label for="a-pass">Şifre</label>
                        <input class="input" id="a-pass" type="password" placeholder="••••••••"></div>
                    <button class="btn btn-primary btn-block" type="submit">Giriş Yap</button>
                </form>
            </div>`;
        document.getElementById('admin-login').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await API.post('auth.php?action=login', {
                    email: document.getElementById('a-email').value.trim(),
                    password: document.getElementById('a-pass').value,
                });
                currentUser = (await API.get('auth.php?action=me')).user;
                if (currentUser && currentUser.is_admin) {
                    showToast(res.message, 'success');
                    renderNavbar();
                    initPage();
                } else {
                    await API.post('auth.php?action=logout');
                    showToast('Bu hesabın yönetici yetkisi yok.', 'error');
                    initPage();
                }
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
        return;
    }
    if (!currentUser.is_admin) {
        body.innerHTML = `
            <div class="auth-wrap">
                <h1>Erişim reddedildi ⛔</h1>
                <p class="sub">Bu sayfa yalnızca yöneticiler içindir.</p>
                <button class="btn btn-primary btn-block" onclick="location.href='index.html'">Ana Sayfaya Dön</button>
            </div>`;
        return;
    }

    body.innerHTML = `
        <div class="page-head">
            <h1>Yönetim Paneli</h1>
            <p>Film, dizi ve anime ekleyin, düzenleyin; kapak/afişler otomatik indirilir.</p>
        </div>
        <div class="stat-cards mb-16" id="stats"></div>

        <div class="section">
            <h3 id="form-title">➕ Yeni İçerik Ekle</h3>
            <form id="content-form" class="review-form mt-8">
                <div class="form-grid">
                    <div class="field">
                        <label for="c-title">Başlık *</label>
                        <input class="input" id="c-title" maxlength="255" placeholder="Örn. The Godfather">
                    </div>
                    <div class="field">
                        <label for="c-type">Tür *</label>
                        <select class="input" id="c-type">
                            <option value="movie">Film</option>
                            <option value="series">Dizi</option>
                            <option value="anime">Anime</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="c-genre">Yapım türü *</label>
                        <input class="input" id="c-genre" maxlength="100" placeholder="Örn. Dram, Bilim Kurgu">
                    </div>
                    <div class="field">
                        <label for="c-year">Yıl *</label>
                        <input class="input" id="c-year" type="number" min="1900" max="2100" placeholder="1990">
                    </div>
                </div>
                <div class="field">
                    <label for="c-summary">Özet *</label>
                    <textarea class="input" id="c-summary" maxlength="20000" placeholder="Kısa bir açıklama yazın..."></textarea>
                </div>
                <label class="field-check" style="margin-bottom:14px;display:flex;align-items:center;gap:8px;font-size:14px;color:var(--muted);cursor:pointer;">
                    <input type="checkbox" id="c-fetch" checked> Eklenince afişi harici API'den otomatik indir (Jikan/TMDB/Wikipedia)
                </label>
                <div style="display:flex;gap:8px;">
                    <button class="btn btn-primary" type="submit">Kaydet</button>
                    <button class="btn hidden" type="button" id="btn-cancel-edit">Düzenlemeyi İptal</button>
                </div>
            </form>
        </div>

        <div class="section">
            <div class="filters" style="padding-top:0;">
                <h3 style="margin:0;font-size:19px;">İçerikler</h3>
                <div class="grow"></div>
                <input class="input search-input" id="admin-q" type="search" placeholder="Başlık veya tür ara...">
                <select class="input" id="admin-type" style="width:auto;">
                    <option value="">Tüm Türler</option>
                    <option value="movie">Film</option>
                    <option value="series">Dizi</option>
                    <option value="anime">Anime</option>
                </select>
                <button class="btn btn-sm" id="btn-fetch-all">🖼️ Tüm Afişleri Çek</button>
            </div>
            <div id="content-table"></div>
        </div>`;

    document.getElementById('content-form').addEventListener('submit', onFormSubmit);
    document.getElementById('btn-cancel-edit').addEventListener('click', cancelEdit);
    document.getElementById('admin-q').addEventListener('input', debounce(loadTable, 300));
    document.getElementById('admin-type').addEventListener('change', loadTable);
    document.getElementById('btn-fetch-all').addEventListener('click', fetchAllPosters);

    loadStats();
    loadTable();
}

async function loadStats() {
    try {
        const data = await API.get('admin.php?action=stats');
        const s = data.stats;
        const cards = [
            ['Toplam İçerik', s.total, 'var(--accent)'],
            ['Film', s.movie, 'var(--accent)'],
            ['Dizi', s.series, 'var(--warning)'],
            ['Anime', s.anime, 'var(--success)'],
            ['Afişli', s.with_poster, 'var(--success)'],
            ['Afişsiz', s.without_poster, 'var(--danger)'],
        ];
        document.getElementById('stats').innerHTML = cards.map(([label, val, color]) => `
            <div class="stat-card"><div style="color:${color};font-size:30px;font-weight:800;">${val}</div>
            <div style="color:var(--muted);font-size:13px;">${label}</div></div>`).join('');
    } catch (e) {
        document.getElementById('stats').innerHTML = `<div class="alert alert-error">${escapeHtml(e.message)}</div>`;
    }
}

async function loadTable() {
    const box = document.getElementById('content-table');
    box.innerHTML = '<div class="loading"><div class="spinner"></div></div>';
    const params = {
        q: document.getElementById('admin-q').value.trim(),
        type: document.getElementById('admin-type').value,
    };
    try {
        const data = await API.get(withQuery('admin.php?action=contents', params));
        if (!data.contents.length) {
            box.innerHTML = '<div class="empty">İçerik bulunamadı.</div>';
            return;
        }
        box.innerHTML = `
            <table class="table">
                <thead>
                    <tr>
                        <th></th><th>Başlık</th><th>Tür</th><th>Yapım Türü</th><th>Yıl</th><th>Puan</th><th>Afiş</th><th style="text-align:right;">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    ${data.contents.map(c => `
                        <tr data-id="${c.content_id}">
                            <td><img class="poster-thumb" src="${itemImg(c, 140, 200)}" alt=""></td>
                            <td class="t-title">${escapeHtml(c.title)}</td>
                            <td>${typeBadge(c.type)}</td>
                            <td>${escapeHtml(c.genre)}</td>
                            <td>${c.release_year}</td>
                            <td>${c.avg_rating != null ? c.avg_rating : '—'}</td>
                            <td>${c.has_poster
                                ? '<span style="color:var(--success);font-size:12.5px;font-weight:700;">● İndirildi</span>'
                                : '<span style="color:var(--danger);font-size:12.5px;font-weight:700;">● Yok</span>'}</td>
                            <td style="text-align:right;white-space:nowrap;">
                                <button class="btn btn-sm" data-poster="${c.content_id}" title="Afişi indir/yenile">Afiş</button>
                                <button class="btn btn-sm" data-edit="${c.content_id}">Düzenle</button>
                                <button class="btn btn-sm btn-danger" data-del="${c.content_id}">Sil</button>
                            </td>
                        </tr>`).join('')}
                </tbody>
            </table>`;
        box.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => startEdit(parseInt(b.dataset.edit, 10))));
        box.querySelectorAll('[data-del]').forEach(b => b.addEventListener('click', () => deleteContent(parseInt(b.dataset.del, 10))));
        box.querySelectorAll('[data-poster]').forEach(b => b.addEventListener('click', async () => {
            b.disabled = true; b.textContent = 'Çekiliyor...';
            try {
                await API.post('admin.php?action=fetch_poster', { content_id: b.dataset.poster, force: '1' });
                showToast('Afiş indirildi.', 'success');
            } catch (err) { showToast('Afiş alınamadı: ' + err.message, 'error'); }
            loadTable(); loadStats();
        }));
    } catch (e) {
        box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`;
    }
}

function startEdit(id) {
    editingId = id;
    document.getElementById('form-title').textContent = '✏️ İçeriği Düzenle (#id ' + id + ')';
    document.getElementById('btn-cancel-edit').classList.remove('hidden');
    const btn = document.querySelector('#content-form button[type="submit"]');
    btn.textContent = 'Güncelle';
    const c = window._contentCache && window._contentCache[id];
    if (c) {
        document.getElementById('c-title').value = c.title;
        document.getElementById('c-type').value = c.type;
        document.getElementById('c-genre').value = c.genre;
        document.getElementById('c-year').value = c.release_year;
        document.getElementById('c-summary').value = c.summary;
    }
    document.getElementById('form-title').scrollIntoView({ behavior: 'smooth' });
}

function cancelEdit() {
    editingId = null;
    document.getElementById('form-title').textContent = '➕ Yeni İçerik Ekle';
    document.getElementById('btn-cancel-edit').classList.add('hidden');
    document.querySelector('#content-form button[type="submit"]').textContent = 'Kaydet';
    document.getElementById('content-form').reset();
}

function formBody() {
    return {
        title: document.getElementById('c-title').value.trim(),
        type: document.getElementById('c-type').value,
        genre: document.getElementById('c-genre').value.trim(),
        release_year: document.getElementById('c-year').value || '0',
        summary: document.getElementById('c-summary').value.trim(),
        fetch_poster: document.getElementById('c-fetch').checked ? '1' : '0',
    };
}

async function onFormSubmit(e) {
    e.preventDefault();
    const button = e.target.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        let res;
        if (editingId) {
            res = await API.post('admin.php?action=edit', { content_id: editingId, ...formBody() });
            showToast(res.message, 'success');
            cancelEdit();
        } else {
            res = await API.post('admin.php?action=add', formBody());
            showToast(res.message, 'success');
            if (res.poster && !res.poster.found) { /* bilgi toast gösterildi zaten */ }
            document.getElementById('content-form').reset();
        }
        loadTable(); loadStats();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        button.disabled = false;
    }
}

async function deleteContent(id) {
    if (!confirm('Bu içerik kalıcı olarak silinecek. Emin misiniz?')) return;
    try {
        const res = await API.post('admin.php?action=delete', { content_id: id });
        showToast(res.message, 'success');
        loadTable(); loadStats();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function fetchAllPosters() {
    if (!confirm('Afişi olmayan tüm içerikler için poster çekilecek. Bu birkaç dakika sürebilir. Devam edilsin mi?')) return;
    const btn = document.getElementById('btn-fetch-all');
    btn.disabled = true; btn.textContent = 'Çekiliyor...';
    try {
        const res = await API.post('admin.php?action=fetch_all');
        showToast(res.message, 'success');
        loadTable(); loadStats();
    } catch (err) {
        showToast('Hata: ' + err.message, 'error');
    } finally {
        btn.disabled = false; btn.textContent = '🖼️ Tüm Afişleri Çek';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(async () => {
        if (currentUser && currentUser.is_admin) {
            const cd = await API.get('admin.php?action=contents').catch(() => null);
            if (cd) {
                window._contentCache = {};
                cd.contents.forEach(c => { window._contentCache[c.content_id] = c; });
            }
        }
        initPage();
    });
});

function debounce(fn, ms) {
    let t;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}