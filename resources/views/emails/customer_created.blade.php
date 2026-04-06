<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 32px; }
        .card { background: #fff; max-width: 480px; margin: 0 auto; border-radius: 8px; padding: 36px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .logo { font-size: 1.4rem; font-weight: bold; letter-spacing: 2px; color: #1a1a2e; margin-bottom: 24px; }
        h2 { font-size: 1.1rem; color: #1a1a2e; margin-bottom: 12px; }
        p { font-size: 0.9rem; color: #555; line-height: 1.6; margin-bottom: 16px; }
        .credentials { background: #f8f9fa; border-radius: 6px; padding: 16px 20px; margin: 20px 0; }
        .credentials p { margin: 4px 0; font-size: 0.88rem; }
        .credentials strong { color: #1a1a2e; }
        .btn { display: inline-block; background: #1a1a2e; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 4px; font-size: 0.88rem; margin-top: 8px; }
        .footer { font-size: 0.78rem; color: #aaa; margin-top: 28px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">OVOL</div>
        <h2>Bem-vindo ao Portal de Cliente</h2>
        <p>Olá {{ $customer->first_name }},</p>
        <p>A sua conta de acesso ao portal OVOL B2B foi criada. Utilize as credenciais abaixo para iniciar sessão.</p>

        <div class="credentials">
            <p><strong>Email:</strong> {{ $customer->email }}</p>
            <p><strong>Password:</strong> {{ $plainPassword }}</p>
        </div>

        <p>Por segurança, altere a sua password após o primeiro início de sessão.</p>

        <a href="{{ url('/loja/login') }}" class="btn">Entrar no Portal</a>

        <div class="footer">
            Se não esperava este email, ignore-o ou contacte o administrador.
        </div>
    </div>
</body>
</html>
