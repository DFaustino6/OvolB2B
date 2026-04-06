@extends('layouts.admin')

@section('title', 'Dashboard')
@section('nav_dashboard', 'active')

@section('styles')
<style>
    .stat-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 28px;
    }
    .stat-card {
        background: #fff;
        border-radius: 8px;
        padding: 20px 24px;
        box-shadow: 0 1px 6px rgba(0,0,0,.07);
        border-left: 4px solid #e0e0e0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .stat-card.blue   { border-left-color: #2980b9; }
    .stat-card.green  { border-left-color: #27ae60; }
    .stat-card.orange { border-left-color: #f39c12; }
    .stat-card.purple { border-left-color: #8e44ad; }
    .stat-card .label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #999; }
    .stat-card .value { font-size: 1.9rem; font-weight: bold; color: #1a1a2e; line-height: 1.1; }
    .stat-card .sub   { font-size: 0.76rem; color: #bbb; }

    .dash-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    .section-card { background: #fff; border-radius: 8px; padding: 20px 24px; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
    .section-card .section-head {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0;
    }
    .section-card .section-head h3 { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px; color: #999; margin: 0; }
    .section-card .section-head a  { font-size: 0.78rem; color: #4f8ef7; text-decoration: none; }
    .section-card .section-head a:hover { text-decoration: underline; }

    .mini-table { width: 100%; border-collapse: collapse; }
    .mini-table td { padding: 9px 4px; font-size: 0.84rem; border-bottom: 1px solid #f5f5f5; vertical-align: middle; }
    .mini-table tr:last-child td { border-bottom: none; }
    .mini-table tr:hover td { background: #fafafa; }
    .mini-table .muted { color: #aaa; font-size: 0.78rem; }
    .mini-table .num   { color: #bbb; font-size: 0.78rem; width: 32px; }
    .mini-table .right { text-align: right; }
</style>
@endsection

@section('content')
<div class="container">

    <div class="stat-cards">
        <div class="stat-card green">
            <div class="label">Receita Total</div>
            <div class="value" id="dash-revenue">—</div>
            <div class="sub">encomendas confirmadas</div>
        </div>
        <div class="stat-card orange">
            <div class="label">Encomendas Pendentes</div>
            <div class="value" id="dash-pending">—</div>
            <div class="sub">aguardam ação</div>
        </div>
        <div class="stat-card blue">
            <div class="label">Total de Clientes</div>
            <div class="value" id="dash-customers-total">—</div>
            <div class="sub">clientes registados</div>
        </div>
        <div class="stat-card purple">
            <div class="label">Produtos Ativos</div>
            <div class="value" id="dash-products-total">—</div>
            <div class="sub">no catálogo</div>
        </div>
    </div>

    <div class="dash-grid" style="margin-bottom: 20px;">
        <div class="section-card">
            <div class="section-head">
                <h3>Últimas Encomendas</h3>
                <a href="{{ url('/admin/orders') }}">Ver todas →</a>
            </div>
            <table class="mini-table" id="dash-orders">
                <tr><td class="loading-cell">A carregar...</td></tr>
            </table>
        </div>

        <div class="section-card">
            <div class="section-head">
                <h3>Últimos Clientes</h3>
                <a href="{{ url('/admin/customers') }}">Ver todos →</a>
            </div>
            <table class="mini-table" id="dash-customers">
                <tr><td class="loading-cell">A carregar...</td></tr>
            </table>
        </div>
    </div>

    <div class="section-card">
        <div class="section-head">
            <h3>Top 5 Produtos Mais Vendidos</h3>
            <a href="{{ url('/admin/catalog/products') }}">Ver catálogo →</a>
        </div>
        <table class="mini-table" id="dash-bestsellers">
            <tr><td class="loading-cell">A carregar...</td></tr>
        </table>
    </div>

</div>
@endsection

@section('scripts')
<script>
function pageInit() {
    apiFetch('GET', '/dashboard').done(function (res) {
        const data = res.data ?? res;
        $('#dash-revenue').text('€ ' + data.total_revenue);
        $('#dash-pending').text(data.pending_orders);
        $('#dash-customers-total').text(data.total_customers);
        $('#dash-products-total').text(data.total_products);

        const ordersTable = $('#dash-orders').empty();
        if (!data.last_orders.length) {
            ordersTable.append('<tr><td class="empty-cell">Sem encomendas.</td></tr>');
        } else {
            data.last_orders.forEach(o => ordersTable.append(`
                <tr style="cursor:pointer" onclick="window.location='/admin/orders/${o.id}'">
                    <td class="muted" style="width:36px">#${o.id}</td>
                    <td>${o.customer || '—'}</td>
                    <td>${badge(o.status, o.status_label)}</td>
                    <td class="right"><strong>${fmt(o.total)}</strong></td>
                </tr>
            `));
        }

        const custTable = $('#dash-customers').empty();
        if (!data.last_customers.length) {
            custTable.append('<tr><td class="empty-cell">Sem clientes.</td></tr>');
        } else {
            data.last_customers.forEach(c => custTable.append(`
                <tr style="cursor:pointer" onclick="window.location='/admin/customers'">
                    <td><strong>${c.name}</strong><br><span class="muted">${c.email}</span></td>
                    <td class="muted">${c.company || '—'}</td>
                    <td class="muted right">${c.created_at}</td>
                </tr>
            `));
        }

        const bsTable = $('#dash-bestsellers').empty();
        if (!data.bestsellers.length) {
            bsTable.append('<tr><td class="empty-cell">Sem dados de vendas.</td></tr>');
        } else {
            data.bestsellers.forEach((p, i) => bsTable.append(`
                <tr>
                    <td class="num">${i + 1}</td>
                    <td class="muted" style="width:100px">${p.sku || '—'}</td>
                    <td><strong>${p.name || '—'}</strong></td>
                    <td class="right muted">${p.total_sold} un.</td>
                    <td class="right"><strong>${fmt(p.total_revenue)}</strong></td>
                </tr>
            `));
        }
    }).fail(() => flash('Erro ao carregar dashboard.', true));
}
</script>
@endsection
