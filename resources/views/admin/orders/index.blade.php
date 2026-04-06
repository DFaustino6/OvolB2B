@extends('layouts.admin')

@section('title', 'Encomendas')
@section('nav_orders', 'active')

@section('styles')
<style>
    .filters { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
    .filters select, .filters input { padding:7px 10px; border:1px solid #ddd; border-radius:4px; font-size:0.85rem; }
    .filters .btn-sm { align-self:flex-end; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <h2>Encomendas</h2>
    </div>

    <div class="filters">
        <select id="f-status">
            <option value="">Todos os estados</option>
            <option value="draft">Rascunho</option>
            <option value="submitted">Submetida</option>
            <option value="approved">Aprovada</option>
            <option value="preparing">Em preparação</option>
            <option value="shipped">Enviada</option>
            <option value="cancelled">Cancelada</option>
        </select>
        <button class="btn-sm" id="f-apply">Filtrar</button>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Cliente</th>
                <th>Empresa</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Data</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="orders-body">
            <tr><td class="loading-cell" colspan="7">A carregar...</td></tr>
        </tbody>
    </table>

    <div id="pagination" style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px"></div>
</div>
@endsection

@section('scripts')
<script>
let currentPage = 1;

function pageInit() {
    loadOrders(1);
    $('#f-apply').on('click', () => loadOrders(1));
}

function loadOrders(page) {
    currentPage = page;
    const params = { page };
    const status = $('#f-status').val();
    if (status) params.status = status;

    $('#orders-body').html('<tr><td class="loading-cell" colspan="7">A carregar...</td></tr>');

    apiFetch('GET', '/orders?' + $.param(params)).done(function (res) {
        const body = $('#orders-body').empty();

        if (!res.data.length) {
            body.append('<tr><td class="empty-cell" colspan="7">Nenhuma encomenda encontrada.</td></tr>');
            $('#pagination').empty();
            return;
        }

        res.data.forEach(o => {
            body.append(`
                <tr>
                    <td><strong>#${o.id}</strong></td>
                    <td>${o.customer?.name || '—'}</td>
                    <td>${o.customer?.company || '—'}</td>
                    <td>€ ${o.total}</td>
                    <td>${badge(o.status, o.status_label)}</td>
                    <td>${o.created_at}</td>
                    <td class="cell-actions">
                        <a href="/admin/orders/${o.id}" class="btn-sm">Ver</a>
                    </td>
                </tr>
            `);
        });

        renderPagination(res.meta);
    }).fail(() => flash('Erro ao carregar encomendas.', true));
}

function renderPagination(meta) {
    const pg = $('#pagination').empty();
    if (!meta || meta.last_page <= 1) return;

    for (let p = 1; p <= meta.last_page; p++) {
        const btn = $(`<button class="btn-sm" style="${p === currentPage ? 'background:#4f8ef7' : ''}">${p}</button>`);
        btn.on('click', () => loadOrders(p));
        pg.append(btn);
    }
}
</script>
@endsection
