<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 32px; }
        .card { background: #fff; max-width: 560px; margin: 0 auto; border-radius: 8px; padding: 36px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .logo { font-size: 1.4rem; font-weight: bold; letter-spacing: 2px; color: #1a1a2e; margin-bottom: 24px; }
        h2 { font-size: 1.1rem; color: #1a1a2e; margin-bottom: 12px; }
        p { font-size: 0.9rem; color: #555; line-height: 1.6; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 0.88rem; }
        th { text-align: left; border-bottom: 2px solid #eee; padding: 6px 8px; color: #1a1a2e; }
        td { padding: 6px 8px; border-bottom: 1px solid #f0f0f0; color: #555; }
        .total-row td { font-weight: bold; color: #1a1a2e; border-top: 2px solid #eee; border-bottom: none; }
        .footer { font-size: 0.78rem; color: #aaa; margin-top: 28px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">OVOL</div>
        <h2>Encomenda #{{ $order->id }} recebida</h2>
        <p>Olá {{ $order->customer->first_name }},</p>
        <p>A sua encomenda foi submetida com sucesso e está a aguardar aprovação.</p>

        <table>
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Qtd.</th>
                    <th>Preço unit.</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product?->name ?? 'N/A' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->price, 2, ',', '.') }} €</td>
                    <td>{{ number_format($item->row_total, 2, ',', '.') }} €</td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3">Total</td>
                    <td>{{ number_format($order->total, 2, ',', '.') }} €</td>
                </tr>
            </tbody>
        </table>

        @if ($order->notes)
        <p><strong>Notas:</strong> {{ $order->notes }}</p>
        @endif

        <div class="footer">
            Receberá uma notificação quando a sua encomenda for aprovada.
        </div>
    </div>
</body>
</html>
