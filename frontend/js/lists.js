async function loadLists() {
    const box = document.getElementById('lists');
    try {
        const data = await API.get('list.php?action=public');
        if (!data.lists.length) {
            box.innerHTML = '<div class="empty">Henüz halka açık liste yok. <a href="mylist.html">İlk sen oluştur!</a></div>';
            return;
        }
        box.innerHTML = data.lists.map(l => `
            <div class="list-card" data-id="${l.list_id}">
                <h4>${escapeHtml(l.list_name)}</h4>
                <div class="owner">
                    <span class="avatar" style="width:28px;height:28px;"><img src="${avatarUrl(l.owner, 52)}" alt=""></span>
                    <a href="profile.html?u=${l.owner.user_id}" onclick="event.stopPropagation()">${escapeHtml(l.owner.user_name + ' ' + l.owner.user_surname)}</a>
                </div>
                <div class="card-meta">
                    <span>📋 ${l.item_count} içerik</span>
                    <span>·</span>
                    <span>Halka açık</span>
                </div>
            </div>`).join('');
    } catch (e) {
        box.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`;
    }
}

async function showList(listId) {
    const box = document.getElementById('view-box');
    try {
        const data = await API.get('list.php?action=get&id=' + listId);
        const l = data.list;
        box.innerHTML = `
            <h3>${escapeHtml(l.list_name)} <span style="font-size:14px;color:var(--muted);font-weight:400;">· ${l.owner.user_name} tarafından</span></h3>
            <div class="mt-16" id="view-items"></div>
            <button class="btn btn-sm mt-8" id="close-view">← Listelere dön</button>`;
        const vb = document.getElementById('view-items');
        if (!l.items.length) {
            vb.innerHTML = '<div class="empty">Bu liste boş.</div>';
        } else {
            vb.innerHTML = l.items.map((it, i) => `
                <div class="list-item">
                    <span class="rank">${i + 1}</span>
                    <img class="thumb" src="${coverUrl(it.cover_image, it.title, it.type, 120, 170)}" alt="">
                    <div class="info">
                        <div class="t"><a href="content.html?id=${it.content_id}">${escapeHtml(it.title)}</a></div>
                        <div class="m">${typeBadge(it.type)} ${it.genre} · ${it.release_year}</div>
                    </div>
                </div>`).join('');
        }
        box.scrollIntoView({ behavior: 'smooth' });
    } catch (e) {
        box.innerHTML = `<div class="alert alert-error mt-16">${escapeHtml(e.message)}</div>`;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(loadLists);

    document.getElementById('lists').addEventListener('click', (e) => {
        const card = e.target.closest('.list-card');
        if (card) showList(parseInt(card.dataset.id, 10));
    });

    document.getElementById('view-box').addEventListener('click', (e) => {
        if (e.target.id === 'close-view') {
            document.getElementById('view-box').innerHTML = '';
            document.getElementById('view-box').scrollIntoView({ behavior: 'smooth' });
        }
    });
});