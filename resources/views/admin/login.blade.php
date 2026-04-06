<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVOL — Backoffice Login</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #1a1a2e; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; border-radius: 10px; padding: 40px; width: 360px; box-shadow: 0 8px 32px rgba(0,0,0,.3); }
        .login-card h1 { font-size: 1.4rem; color: #1a1a2e; margin-bottom: 6px; }
        .login-card p { font-size: 0.85rem; color: #999; margin-bottom: 28px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.83rem; font-weight: bold; color: #555; }
        .form-group input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.9rem; }
        .form-group input:focus { outline: none; border-color: #4f8ef7; }
        #login-btn { width: 100%; padding: 11px; background: #1a1a2e; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 0.95rem; margin-top: 4px; }
        #login-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        #login-error { color: #e74c3c; font-size: 0.83rem; margin-top: 10px; display: none; }
    </style>
</head>
<body>
    <div class="login-card">
        <h1>OVOL Backoffice</h1>
        <p>Área reservada a administradores.</p>
        <div class="form-group">
            <label>Username</label>
            <input type="text" id="username" placeholder="admin" autocomplete="username">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" id="password" placeholder="••••••••" autocomplete="current-password">
        </div>
        <button id="login-btn">Entrar</button>
        <p id="login-error"></p>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        function doLogin() {
            const username = $('#username').val().trim();
            const password = $('#password').val().trim();
            if (!username || !password) return;

            $('#login-btn').prop('disabled', true).text('A entrar...');
            $('#login-error').hide();

            $.ajax({
                method: 'POST',
                url: '/api/v1/admin/auth/login',
                contentType: 'application/json',
                data: JSON.stringify({ username, password }),
                xhrFields: { withCredentials: true },
            }).done(function (res) {
                localStorage.setItem('ovol_admin_token', res.token);
                window.location.href = '{{ url("/admin") }}';
            }).fail(function (xhr) {
                $('#login-error').text(xhr.responseJSON?.message || 'Credenciais inválidas.').show();
                $('#login-btn').prop('disabled', false).text('Entrar');
            });
        }

        $('#login-btn').on('click', doLogin);
        $('#password').on('keypress', e => { if (e.which === 13) doLogin(); });
    </script>
</body>
</html>
