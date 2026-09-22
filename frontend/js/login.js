document.addEventListener('DOMContentLoaded', () => {
    initLayout(() => {
        if (currentUser) {
            location.href = 'index.html';
            return;
        }
        document.getElementById('login-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            if (!email || !password) { showToast('E-posta ve şifre girin.', 'error'); return; }
            try {
                const res = await API.post('auth.php?action=login', { email, password });
                showToast(res.message, 'success');
                const next = new URLSearchParams(location.search).get('next');
                setTimeout(() => location.href = next || 'index.html', 600);
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
    });
});