@extends('layouts.customer')

@section('title', 'Carrinho')

@section('styles')
<style>
    .cart-layout { display: grid; grid-template-columns: 1fr 320px; gap: 24px; align-items: start; }
    .cart-card { background: #fff; border-radius: 8px; box-shadow: 0 1px 6px rgba(0,0,0,.07); overflow: hidden; }
    .cart-card-head { padding: 16px 20px; border-bottom: 1px solid #f0f0f0; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #aaa; }
    .cart-empty-state { padding: 60px 20px; text-align: center; color: #aaa; }
    .cart-empty-state p { font-size: 0.95rem; margin-bottom: 20px; }
    .cart-table { width: 100%; border-collapse: collapse; }
    .cart-table th { padding: 10px 16px; text-align: left; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.3px; color: #888; background: #f9f9f9; border-bottom: 2px solid #f0f0f0; }
    .cart-table td { padding: 14px 16px; border-bottom: 1px solid #f5f5f5; font-size: 0.87rem; vertical-align: middle; }
    .cart-table tr:last-child td { border-bottom: none; }
    .cart-product-name { font-weight: bold; color: #1a1a2e; }
    .cart-product-sku  { font-size: 0.75rem; color: #bbb; margin-top: 2px; }
    .cart-qty-input { width: 60px; padding: 6px 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem; text-align: center; }
    .cart-qty-input:focus { outline: none; border-color: #4f8ef7; }
    .cart-remove { background: none; border: none; color: #ccc; cursor: pointer; font-size: 1.1rem; padding: 4px 8px; line-height: 1; }
    .cart-remove:hover { color: #e74c3c; }

    /* ── Order summary sidebar ───────────────────────── */
    .summary-card { background: #fff; border-radius: 8px; padding: 22px; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
    .summary-title { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #aaa; margin-bottom: 18px; }
    .summary-row { display: flex; justify-content: space-between; font-size: 0.87rem; padding: 8px 0; border-bottom: 1px solid #f5f5f5; }
    .summary-row:last-of-type { border-bottom: none; }
    .summary-total { display: flex; justify-content: space-between; padding: 14px 0 18px; font-size: 1rem; font-weight: bold; border-top: 2px solid #f0f0f0; margin-top: 8px; }
    .summary-total .amount { font-size: 1.4rem; color: #27ae60; }
    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; margin-bottom: 5px; font-size: 0.82rem; font-weight: bold; color: #555; }
    .form-group textarea { width: 100%; padding: 9px 11px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem; resize: vertical; min-height: 80px; }
    .form-group textarea:focus { outline: none; border-color: #4f8ef7; }
    .btn-place-order { width: 100%; background: #27ae60; color: #fff; border: none; padding: 14px; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: bold; }
    .btn-place-order:hover:not(:disabled) { background: #219a52; }
    .btn-place-order:disabled { opacity: 0.5; cursor: not-allowed; }
    .continue-link { display: block; text-align: center; margin-top: 12px; font-size: 0.83rem; color: #999; text-decoration: none; }
    .continue-link:hover { color: #555; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Carrinho</h1>
    </div>

    {{-- Empty state --}}
    <div id="cart-empty-wrap" style="display:none">
        <div class="cart-card">
            <div class="cart-empty-state">
                <p>O seu carrinho está vazio.</p>
                <a href="{{ url('/loja') }}" class="btn-primary">Ir ao Catálogo</a>
            </div>
        </div>
    </div>

    {{-- Cart content --}}
    <div id="cart-content-wrap" style="display:none">
        <div class="cart-layout">

            <div>
                <div class="cart-card">
                    <div class="cart-card-head">Produtos selecionados</div>
                    <table class="cart-table">
                        <thead>
                            <tr><th>Produto</th><th>Preço</th><th>Qtd</th><th>Subtotal</th><th></th></tr>
                        </thead>
                        <tbody id="cart-tbody"></tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="summary-card">
                    <div class="summary-title">Resumo da Encomenda</div>
                    <div id="summary-lines"></div>
                    <div class="summary-total">
                        <span>Total</span>
                        <span class="amount" id="summary-total">€ 0,00</span>
                    </div>
                    <div class="form-group">
                        <label>Notas</label>
                        <textarea id="order-notes" placeholder="Indicações de entrega, referência interna, etc."></textarea>
                    </div>
                    <button class="btn-place-order" id="place-order-btn">Criar Encomenda</button>
                    <a href="{{ url('/loja') }}" class="continue-link">← Continuar a comprar</a>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
function pageInit() {
    renderCartPage();
}

function renderCartPage() {
    const items = Object.values(window.cart);

    if (!items.length) {
        $('#cart-empty-wrap').show();
        $('#cart-content-wrap').hide();
        return;
    }

    $('#cart-empty-wrap').hide();
    $('#cart-content-wrap').show();

    const tbody = $('#cart-tbody').empty();
    const summaryLines = $('#summary-lines').empty();
    let total = 0;

    items.forEach(item => {
        const sub = item.price * item.quantity;
        total += sub;

        const $row = $(`
            <tr data-id="${item.id}">
                <td>
                    <div class="cart-product-name">${item.name}</div>
                    <div class="cart-product-sku">${item.sku}</div>
                </td>
                <td>${fmt(item.price)}</td>
                <td><input type="number" class="cart-qty-input" min="1" value="${item.quantity}" data-id="${item.id}"></td>
                <td class="row-sub"><strong>${fmt(sub)}</strong></td>
                <td><button class="cart-remove" data-id="${item.id}" title="Remover">×</button></td>
            </tr>
        `);
        tbody.append($row);

        summaryLines.append(`
            <div class="summary-row">
                <span style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${item.name}</span>
                <span>${item.quantity} × ${fmt(item.price)}</span>
            </div>
        `);
    });

    $('#summary-total').text(fmt(total));

    // Qty change
    tbody.find('.cart-qty-input').on('change', function () {
        const id  = parseInt($(this).data('id'));
        const qty = Math.max(1, parseInt($(this).val()) || 1);
        $(this).val(qty);
        window.cart[id].quantity = qty;
        window.saveCart();
        renderCartPage();
    });

    // Remove
    tbody.find('.cart-remove').on('click', function () {
        delete window.cart[parseInt($(this).data('id'))];
        window.saveCart();
        renderCartPage();
    });
}

$('#place-order-btn').on('click', function () {
    const items = Object.values(window.cart).map(item => ({
        product_id: item.id,
        quantity:   item.quantity,
    }));

    if (!items.length) return;

    $(this).prop('disabled', true).text('A criar encomenda...');

    apiFetch('POST', '/orders', {
        items,
        notes: $('#order-notes').val().trim() || null,
    }).done(function (res) {
        const order = res.data ?? res;
        window.cart = {};
        window.saveCart();
        flash('Encomenda #' + order.id + ' criada com sucesso!');
        window.location.href = '/loja/encomendas/' + order.id;
    }).fail(function (xhr) {
        flash(xhr.responseJSON?.message || 'Erro ao criar encomenda.', true);
        $('#place-order-btn').prop('disabled', false).text('Criar Encomenda');
    });
});
</script>
@endsection
