@extends('layouts.customer')

@section('title', 'As Minhas Encomendas')
@section('nav_orders', 'active')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>As Minhas Encomendas</h1>
    </div>

    <table class="data-table" id="orders-table" style="display:none">
        <thead>
            <tr>
                <th>#</th>
                <th>Estado</th>
                <th>Total</th>
                <th>Notas</th>
                <th>Data</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="orders-body">
            <tr><td class="loading-cell" colspan="6">A carregar...</td></tr>
        </tbody>
    </table>
    <div id="orders-loading" style="text-align:center;padding:40px;color:#bbb">A carregar...</div>
    <div id="orders-empty" style="display:none;text-align:center;padding:60px;color:#aaa;font-style:italic">
        Ainda não tem encomendas.<br><br>
        <a href="{{ url('/loja') }}" class="btn-primary">Ir ao Catálogo</a>
    </div>
</div>
@endsection

@section('scripts')
<script>
function pageInit() {
    loadOrders();
}

function loadOrders() {
    apiFetch('GET', '/orders').done(function (res) {
        const orders = res.data || [];
        const tbody  = $('#orders-body').empty();

        $('#orders-loading').hide();

        if (!orders.length) {
            $('#orders-empty').show();
            return;
        }

        orders.forEach(o => {
            tbody.append(`
                <tr id="order-row-${o.id}">
                    <td><strong>#${o.id}</strong></td>
                    <td class="order-status-cell">${badge(o.status, o.status_label)}</td>
                    <td>${fmt(o.total)}</td>
                    <td style="color:#888;font-size:0.83rem">${o.notes || '—'}</td>
                    <td>${o.created_at}</td>
                    <td><a href="/loja/encomendas/${o.id}" class="btn-primary" style="padding:5px 12px;font-size:0.8rem">Ver</a></td>
                </tr>
            `);
        });

        $('#orders-table').show();
    }).fail(() => {
        $('#orders-loading').hide();
        flash('Erro ao carregar encomendas.', true);
    });
}

// Called by layout when a Socket.io event arrives for this customer
function onOrderStatusUpdated(data) {
    const $row = $('#order-row-' + data.order_id);
    if ($row.length) {
        $row.find('.order-status-cell').html(badge(data.status, data.status_label));
        $row.addClass('highlight-update');
        setTimeout(() => $row.removeClass('highlight-update'), 2000);
    } else {
        loadOrders();
    }
}
</script>
<style>
@keyframes highlight { 0%,100% { background: inherit; } 50% { background: #fffbe6; } }
.highlight-update { animation: highlight 1.5s ease; }
</style>
@endsection
