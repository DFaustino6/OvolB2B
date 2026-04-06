<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVOL — Entrar</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #1a1a2e; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #fff; border-radius: 10px; padding: 40px 36px; width: 100%; max-width: 380px; box-shadow: 0 8px 32px rgba(0,0,0,.3); }
        .login-logo { font-size: 1.6rem; font-weight: bold; letter-spacing: 2px; color: #1a1a2e; text-align: center; margin-bottom: 6px; }
        .login-sub  { font-size: 0.82rem; color: #aaa; text-align: center; margin-bottom: 32px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.83rem; font-weight: bold; color: #555; }
        .form-group input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.9rem; }
        .form-group input:focus { outline: none; border-color: #4f8ef7; }
        #login-btn { width: 100%; background: #1a1a2e; color: #fff; border: none; padding: 12px; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: bold; margin-top: 8px; }
        #login-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        #login-error { color: #e74c3c; font-size: 0.83rem; margin-top: 10px; text-align: center; display: none; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-logo">OVOL</div>
        <div class="login-sub">Portal de Cliente</div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" id="email" placeholder="email@empresa.pt" autocomplete="email">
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
        const email    = $('#email').val().trim();
        const password = $('#password').val();
        if (!email || !password) return;

        $('#login-btn').prop('disabled', true).text('A entrar...');
        $('#login-error').hide();

        $.ajax({
            method: 'POST', url: '/api/v1/auth/login',
            contentType: 'application/json',
            data: JSON.stringify({ email, password }),
            xhrFields: { withCredentials: true },
        }).done(function (res) {
            localStorage.setItem('ovol_token', res.token);
            window.location.href = '{{ url("/loja") }}';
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
