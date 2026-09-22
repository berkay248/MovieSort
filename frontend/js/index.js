let selectedType = '';
let selectedGenre = '';

function contentCard(c) {
    return `
        <div class="card" onclick="location.href='content.html?id=${c.content_id}'">
            <img class="card-cover" src="${coverUrl(c.cover_image, c.title, c.type, 380, 560)}" alt="${escapeHtml(c.title)}" loading="lazy">
            <div class="card-body">
                <div class="card-title">${escapeHtml(c.title)}</div>
                <div class="card-meta">
                    ${typeBadge(c.type)}
                    <span>${c.genre}</span>
                    <span>·</span>
                    <span>${c.release_year}</span>
                </div>
                ${ratingHTML(c.avg_rating, c.review_count)}
            </div>
        </div>`;
}

async function loadContents() {
    const grid = document.getElementById('grid');
    grid.innerHTML = '<div class="loading"><div class="spinner"></div><div>Yükleniyor...</div></div>';

    const search = document.getElementById('search-box').value.trim();
    const params = { type: selectedType, genre: selectedGenre, q: search };
    try {
        const data = await API.get('content.php?action=list' + qs(params));
        const genres = document.getElementById('genre-filter');
        if (genres.options.length <= 1) {
            for (const g of data.genres || []) {
                const opt = document.createElement('option');
                opt.value = g;
                opt.textContent = g;
                genres.appendChild(opt);
            }
        }
        document.getElementById('count-line').textContent =
            data.count === 0 ? 'Sonuç bulunamadı.' : `${data.count} içerik listeleniyor`;

        grid.innerHTML = data.count
            ? data.contents.map(contentCard).join('')
            : '<div class="empty">Aradığınız kriterlere uygun içerik bulunamadı.</div>';
    } catch (e) {
        grid.innerHTML = `<div class="empty">${escapeHtml(e.message)}</div>`;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initLayout(loadContents);

    document.querySelectorAll('.chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            selectedType = chip.dataset.type;
            loadContents();
        });
    });

    document.getElementById('genre-filter').addEventListener('change', (e) => {
        selectedGenre = e.target.value;
        loadContents();
    });

    document.getElementById('search-box').addEventListener('input', debounce(loadContents, 350));
});

function debounce(fn, ms) {
    let t;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}