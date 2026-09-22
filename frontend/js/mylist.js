let allContents = [];
let editingListId = null;

function privacyLabel(p) {
    return p === 'private' ? '🔒 Özel' : '🌍 Herkese açık';
}

async function loadMyLists() {
    const box = document.getElementById('mylists');
    try {
        const data = await API.get('list.php?action=mylists');
        if (!data.lists.length) {
            box.innerHTML = '<div class="empty">Henüz bir listen yok. Yukarıdan ilk listeni oluştur!</div>';
            return;
        }
        box.innerHTML = data.lists.map(l => `
            <div class="list-card">
                <h4>${escapeHtml(l.list_name)}</h4>
                <div class="card-meta mb-16">
                    <span>${privacyLabel(l.privacy_status)}</span>
                    <span>·</span>
                    <span>${l.item_count} içerik</span>
                </div>
                <button class="btn btn-sm btn-primary" data-edit="${l.list_id}">Düzenle</button>
            </div>`).join('');

        if (!allContents.length) {
            const cd = await API.get('content.php?action=list');
            allContents = cd.contents;
        }
    } catch (e) {
        box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`;
    }
}

async function editList(listId) {
    editingListId = listId;
    const box = document.getElementById('editor-box');
    box.scrollIntoView({ behavior: 'smooth' });
    try {
        const data = await API.get('list.php?action=get&id=' + listId);
        const l = data.list;

        const currentIds = l.items.map(it => it.content_id);
        const addOptions = allContents
            .filter(c => !currentIds.includes(c.content_id))
            .map(c => `<option value="${c.content_id}">${escapeHtml(c.title)} (${TYPE_LABELS[c.type]})</option>`)
            .join('');

        box.innerHTML = `
            <div class="review-form">
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
                    <h3 style="margin:0;">📋 ${escapeHtml(l.list_name)}</h3>
                    <span class="badge" style="background:var(--navy-2);color:var(--muted);border:1px solid var(--border-2);">${privacyLabel(l.privacy_status)}</span>
                    <div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap;">
                        <button class="btn btn-sm" id="btn-rename">İsmi Değiştir</button>
                        <button class="btn btn-sm" id="btn-privacy">Gizliliği Değiştir</button>
                        <button class="btn btn-sm btn-danger" id="btn-delete-list">Listeyi Sil</button>
                    </div>
                </div>

                <div id="items-box" class="mt-8"></div>

                <div class="card-meta" style="margin-top:16px;">İçerik ekle</div>
                ${
                    addOptions
                    ? `<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                           <select class="input" id="add-select" style="flex:1;min-width:220px;">
                               <option value="">-- İçerik seç --</option>
                               ${addOptions}
                           </select>
                           <button class="btn btn-primary" id="btn-add-item">Ekle</button>
                       </div>`
                    : '<div class="empty" style="padding:10px;">Tüm içerikler zaten bu listede.</div>'
                }
            </div>`;

        const itemsBox = document.getElementById('items-box');
        if (!l.items.length) {
            itemsBox.innerHTML = '<div class="empty" style="padding:14px;">Bu liste boş. Aşağıdan içerik ekle.</div>';
        } else {
            itemsBox.innerHTML = l.items.map((it, i) => `
                <div class="list-item">
                    <span class="rank">${i + 1}</span>
                    <img class="thumb" src="${coverUrl(it.cover_image, it.title, it.type, 120, 170)}" alt="">
                    <div class="info">
                        <div class="t"><a href="content.html?id=${it.content_id}">${escapeHtml(it.title)}</a></div>
                        <div class="m">${typeBadge(it.type)} ${it.genre} · ${it.release_year}</div>
                    </div>
                    <div class="actions">
                        <button class="btn btn-sm" data-move="up" data-id="${it.content_id}" title="Yukarı taşı" ${i === 0 ? 'disabled' : ''}>↑</button>
                        <button class="btn btn-sm" data-move="down" data-id="${it.content_id}" title="Aşağı taşı" ${i === l.items.length - 1 ? 'disabled' : ''}>↓</button>
                        <button class="btn btn-sm btn-danger" data-remove="${it.content_id}" title="Listeden çıkar">✕</button>
                    </div>
                </div>`).join('');
        }
    } catch (e) {
        box.innerHTML = `<div class="alert alert-error">${escapeHtml(e.message)}</div>`;
    }
}

async function refreshEditor() {
    await loadMyLists();
    if (editingListId) await editList(editingListId);
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(async () => {
        if (!requireLogin()) return;
        await loadMyLists();

        document.getElementById('create-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('new-list-name').value.trim();
            const privacy = document.getElementById('new-list-privacy').value;
            if (!name) { showToast('Liste adı boş olamaz.', 'error'); return; }
            try {
                await API.post('list.php?action=create', { list_name: name, privacy_status: privacy });
                showToast('Liste oluşturuldu.', 'success');
                document.getElementById('new-list-name').value = '';
                await loadMyLists();
            } catch (err) {
                showToast(err.message, 'error');
            }
        });

        document.getElementById('mylists').addEventListener('click', (e) => {
            const btn = e.target.closest('[data-edit]');
            if (btn) editList(parseInt(btn.dataset.edit, 10));
        });

        document.getElementById('editor-box').addEventListener('click', async (e) => {
            if (!editingListId) return;

            if (e.target.id === 'btn-delete-list') {
                if (!confirm('Bu listeyi silmek istediğinize emin misiniz?')) return;
                try {
                    await API.post('list.php?action=delete', { list_id: editingListId });
                    showToast('Liste silindi.', 'success');
                    editingListId = null;
                    document.getElementById('editor-box').innerHTML = '';
                    await loadMyLists();
                } catch (err) { showToast(err.message, 'error'); }
                return;
            }

            if (e.target.id === 'btn-add-item') {
                const contentId = document.getElementById('add-select').value;
                if (!contentId) { showToast('Önce bir içerik seçin.', 'error'); return; }
                try {
                    const res = await API.post('list.php?action=additem', { list_id: editingListId, content_id: contentId });
                    showToast(res.message, 'success');
                    await refreshEditor();
                } catch (err) { showToast(err.message, 'error'); }
                return;
            }

            if (e.target.id === 'btn-rename') {
                const data = await API.get('list.php?action=get&id=' + editingListId);
                const newName = prompt('Yeni liste adı:', data.list.list_name);
                if (newName && newName.trim()) {
                    try {
                        await API.post('list.php?action=rename', { list_id: editingListId, list_name: newName.trim() });
                        showToast('Liste adı güncellendi.', 'success');
                        await refreshEditor();
                    } catch (err) { showToast(err.message, 'error'); }
                }
                return;
            }

            if (e.target.id === 'btn-privacy') {
                const data = await API.get('list.php?action=get&id=' + editingListId);
                const next = data.list.privacy_status === 'public' ? 'private' : 'public';
                try {
                    await API.post('list.php?action=setprivacy', { list_id: editingListId, privacy_status: next });
                    showToast('Gizlilik: ' + (next === 'private' ? '🔒 Özel' : '🌍 Herkese açık'), 'success');
                    await refreshEditor();
                } catch (err) { showToast(err.message, 'error'); }
                return;
            }

            const moveBtn = e.target.closest('[data-move]');
            if (moveBtn) {
                const data = await API.get('list.php?action=get&id=' + editingListId);
                const items = data.list.items;
                const id = parseInt(moveBtn.dataset.id, 10);
                const idx = items.findIndex(it => it.content_id === id);
                const newRank = moveBtn.dataset.move === 'up' ? idx : idx + 2;
                try {
                    await API.post('list.php?action=reorder', { list_id: editingListId, content_id: id, new_rank: newRank });
                    await refreshEditor();
                } catch (err) { showToast(err.message, 'error'); }
                return;
            }

            const removeBtn = e.target.closest('[data-remove]');
            if (removeBtn) {
                try {
                    await API.post('list.php?action=removeitem', { list_id: editingListId, content_id: removeBtn.dataset.remove });
                    showToast('İçerik listeden çıkarıldı.', 'success');
                    await refreshEditor();
                } catch (err) { showToast(err.message, 'error'); }
            }
        });
    });
});