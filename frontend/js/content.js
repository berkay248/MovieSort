let contentId = parseInt(new URLSearchParams(location.search).get('id') || '0', 10);
let pageData = null;

async function load() {
    const info = document.getElementById('detail-info');
    const cover = document.getElementById('cover-box');
    if (!contentId) {
        info.innerHTML = '<div class="empty">İçerik bulunamadı.</div>';
        return;
    }
    try {
        const data = await API.get('content.php?action=get&id=' + contentId);
        pageData = data;
        const c = data.content;
        document.title = c.title + ' | MySort';
        const posterSrc = itemImg(c, 400, 600);
        const fallbackSrc = coverUrl(c.cover_image, c.title, c.type, 400, 600);
        cover.innerHTML =
            `<img class="detail-cover" src="${posterSrc}" alt="${escapeHtml(c.title)}"` +
            (posterSrc !== fallbackSrc
                ? ` onerror="this.onerror=null;this.src='${fallbackSrc}'"`
                : '') +
            '>';

        info.innerHTML = `
            <div class="card-meta mb-16">${typeBadge(c.type)} <span style="color:var(--muted)">${c.genre} · ${c.release_year}</span></div>
            <h1>${escapeHtml(c.title)}</h1>
            <div class="detail-stats">
                <span class="stat-pill">${ratingHTML(c.avg_rating, c.review_count)}</span>
                <span class="stat-pill"><strong>${c.review_count}</strong> yorum</span>
            </div>
            <p class="summary">${escapeHtml(c.summary)}</p>
        `;

        renderReviews(data.reviews);
        renderReviewForm();
    } catch (e) {
        info.innerHTML = `<div class="alert alert-error mt-16">${escapeHtml(e.message)}</div>`;
    }
}

function renderReviewForm() {
    const box = document.getElementById('review-form-box');
    if (!currentUser) {
        box.innerHTML = `
            <h3 style="font-size:19px;">Hmm, bu yapımı izledin mi?</h3>
            <div class="alert mt-16">Puan vermek ve yorum yapmak için <a href="login.html?next=${encodeURIComponent(location.pathname + location.search)}">giriş yap</a> veya <a href="register.html">hesap oluştur</a>.</div>`;
        return;
    }

    const mr = pageData.my_review;
    box.innerHTML = `
        <h3 style="font-size:19px;">${mr ? 'Yorumunu Güncelle' : 'Yorum Yap'}</h3>
        <div class="review-form mt-16">
            <form id="review-form" class="mt-16">
                <div class="field">
                    <label for="rating">Puanın (1 - 10)</label>
                    <select id="rating" class="input" style="max-width:160px;">
                        ${'<option value="">Seç...</option>'}
                        ${Array.from({ length: 10 }, (_, i) => {
                            const v = i + 1;
                            return `<option value="${v}" ${mr && mr.rating === v ? 'selected' : ''}>${v} / 10</option>`;
                        }).join('')}
                    </select>
                </div>
                <div class="field">
                    <label for="review-text">Yorumun</label>
                    <textarea id="review-text" class="input" maxlength="2000" placeholder="Bu yapımı nasıl buldun?">${mr ? escapeHtml(mr.review_text) : ''}</textarea>
                </div>
                <button class="btn btn-primary" type="submit">${mr ? 'Güncelle' : 'Yorumu Gönder'}</button>
                ${mr ? '<button class="btn btn-danger" type="button" id="delete-review" style="margin-left:8px;">Sil</button>' : ''}
            </form>
        </div>`;
}

function renderReviews(reviews) {
    const box = document.getElementById('reviews');
    if (!reviews.length) {
        box.innerHTML = '<div class="empty">Henüz yorum yok. İlkin sen ol!</div>';
        return;
    }
    box.innerHTML = reviews.map(r => `
        <div class="review">
            <div class="review-head">
                <span class="avatar"><img src="${avatarUrl(r.user, 78)}" alt=""></span>
                <div>
                    <div class="review-user">
                        <a href="profile.html?u=${r.user.user_id}">${escapeHtml(r.user.user_name + ' ' + r.user.user_surname)}</a>
                    </div>
                    <div class="review-date">${fmtDate(r.created_at)}</div>
                </div>
                <div style="margin-left:auto;">${ratingHTML(r.rating)}</div>
            </div>
            ${r.review_text ? `<div class="review-text">${escapeHtml(r.review_text)}</div>` : ''}
        </div>`).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(() => {
        document.body.addEventListener('submit', async (e) => {
            if (e.target.id !== 'review-form') return;
            e.preventDefault();
            const rating = document.getElementById('rating').value;
            const text = document.getElementById('review-text').value.trim();
            if (!rating) { showToast('Lütfen bir puan seçin.', 'error'); return; }
            try {
                const res = await API.post('review.php?action=save', { content_id: contentId, rating, review_text: text });
                showToast(res.message, 'success');
                load();
            } catch (err) {
                showToast(err.message, 'error');
            }
        });

        document.body.addEventListener('click', async (e) => {
            if (e.target.id === 'delete-review') {
                try {
                    await API.post('review.php?action=delete', { content_id: contentId });
                    showToast('Yorumunuz silindi.', 'success');
                    load();
                } catch (err) {
                    showToast(err.message, 'error');
                }
            }
        });

        load();
    });
});