document.addEventListener('DOMContentLoaded', () => {
    initLayout(() => {
        if (currentUser) {
            location.href = 'index.html';
            return;
        }
        document.getElementById('register-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const body = {
                user_name: document.getElementById('name').value.trim(),
                user_surname: document.getElementById('surname').value.trim(),
                email: document.getElementById('email').value.trim(),
                password: document.getElementById('password').value,
                password_confirm: document.getElementById('password2').value,
            };
            if (!body.user_name || !body.user_surname || !body.email || !body.password) {
                showToast('Tüm alanları doldurun.', 'error');
                return;
            }
            if (body.password.length < 6) { showToast('Şifre en az 6 karakter olmalı.', 'error'); return; }
            if (body.password !== body.password_confirm) { showToast('Şifreler eşleşmiyor.', 'error'); return; }
            try {
                const res = await API.post('auth.php?action=register', body);
                showToast(res.message, 'success');
                setTimeout(() => location.href = 'index.html', 700);
            } catch (err) {
                showToast(err.message, 'error');
            }
        });
    });
});