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
        .status-badge { display: inline-block; background: #1a1a2e; color: #fff; border-radius: 4px; padding: 4px 14px; font-size: 0.9rem; font-weight: bold; margin: 8px 0 20px; }
        .btn { display: inline-block; background: #1a1a2e; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 4px; font-size: 0.88rem; margin-top: 8px; }
        .footer { font-size: 0.78rem; color: #aaa; margin-top: 28px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">OVOL</div>
        <h2>Atualização da encomenda #{{ $order->id }}</h2>
        <p>Olá {{ $order->customer->first_name }},</p>
        <p>O estado da sua encomenda foi atualizado para:</p>

        <div class="status-badge">{{ $statusLabel }}</div>

        <p>Total: <strong>{{ number_format($order->total, 2, ',', '.') }} €</strong></p>

        <a href="{{ url('/loja/encomendas/' . $order->id) }}" class="btn">Ver encomenda</a>

        <div class="footer">
            Se tiver alguma dúvida, contacte o seu gestor de conta.
        </div>
    </div>
</body>
</html>
