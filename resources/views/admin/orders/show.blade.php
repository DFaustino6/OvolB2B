@extends('layouts.admin')

@section('title', 'Encomenda')
@section('nav_orders', 'active')

@section('styles')
<style>
    .order-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); margin-bottom:20px; }
    .info-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:20px; }
    .info-item .label { font-size:0.75rem; color:#999; margin-bottom:3px; text-transform:uppercase; letter-spacing:0.4px; }
    .info-item .value { font-size:0.92rem; font-weight:bold; color:#1a1a2e; }
    .section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .history-row { display:flex; gap:12px; align-items:center; padding:6px 0; font-size:0.85rem; border-bottom:1px solid #f9f9f9; }
    .history-row:last-child { border-bottom:none; }
    .history-time { color:#aaa; font-size:0.78rem; flex-shrink:0; }
    .status-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:16px; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/admin/orders') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← Encomendas</a>
            <h2 style="margin-top:4px">Encomenda <span id="page-title" style="color:#999;font-weight:normal"></span></h2>
        </div>
    </div>

    <div id="loading" style="color:#bbb;padding:40px;text-align:center">A carregar...</div>

    <div id="wrap" style="display:none">
        <div class="order-card">
            <div class="section-title">Resumo</div>
            <div class="info-grid">
                <div class="info-item"><div class="label">Estado</div><div class="value" id="i-status"></div></div>
                <div class="info-item"><div class="label">Total</div><div class="value" id="i-total"></div></div>
                <div class="info-item"><div class="label">Data</div><div class="value" id="i-date"></div></div>
                <div class="info-item"><div class="label">Cliente</div><div class="value" id="i-customer"></div></div>
                <div class="info-item"><div class="label">Email</div><div class="value" id="i-email"></div></div>
                <div class="info-item"><div class="label">Empresa</div><div class="value" id="i-company"></div></div>
            </div>

            <div id="notes-wrap" style="display:none;margin-bottom:16px">
                <div class="section-title">Notas</div>
                <p id="i-notes" style="font-size:0.87rem;color:#555"></p>
            </div>

            <div class="section-title">Ações</div>
            <div class="status-actions" id="action-btns"></div>
        </div>

        <div class="order-card">
            <div class="section-title">Artigos</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Nome</th>
                        <th>Qtd</th>
                        <th>Preço Unit.</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody id="items-body"></tbody>
            </table>
            <div style="text-align:right;padding:12px 14px;font-weight:bold;font-size:0.9rem">
                Total: <span id="i-total-foot"></span>
            </div>
        </div>

        <div class="order-card">
            <div class="section-title">Histórico de Estados</div>
            <div id="history-list"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const orderId = window.location.pathname.split('/')[3];

const STATUS_LABELS = {
    draft: 'Rascunho', submitted: 'Submetida', approved: 'Aprovada',
    preparing: 'Em preparação', shipped: 'Enviada', cancelled: 'Cancelada',
};

const TRANSITIONS = {
    submitted: ['approved', 'cancelled'],
    approved:  ['preparing', 'cancelled'],
    preparing: ['shipped', 'cancelled'],
};

function pageInit() {
    loadOrder();
}

function loadOrder() {
    apiFetch('GET', '/orders/' + orderId).done(function (res) {
        const o = res.data ?? res;

        $('#page-title').text('#' + o.id);
        $('#i-status').html(badge(o.status, o.status_label));
        $('#i-total').text('€ ' + o.total);
        $('#i-date').text(o.created_at);
        $('#i-customer').text(o.customer?.name || '—');
        $('#i-email').text(o.customer?.email || '—');
        $('#i-company').text(o.customer?.company || '—');

        if (o.notes) {
            $('#i-notes').text(o.notes);
            $('#notes-wrap').show();
        }

        // Items
        const body = $('#items-body').empty();
        (o.items || []).forEach(item => {
            body.append(`
                <tr>
                    <td>${item.sku}</td>
                    <td>${item.name}</td>
                    <td>${item.quantity}</td>
                    <td>€ ${item.price}</td>
                    <td>€ ${item.row_total}</td>
                </tr>
            `);
        });
        $('#i-total-foot').text('€ ' + o.total);

        // History
        const hist = $('#history-list').empty();
        (o.status_history || []).forEach(h => {
            hist.append(`
                <div class="history-row">
                    ${badge(h.status, h.status_label)}
                    <span class="history-time">${h.created_at}</span>
                </div>
            `);
        });

        // Action buttons
        renderActions(o.status);

        $('#loading').hide();
        $('#wrap').show();
    }).fail(() => flash('Erro ao carregar encomenda.', true));
}

function renderActions(status) {
    const btns = $('#action-btns').empty();
    const next = TRANSITIONS[status] || [];

    if (!next.length) {
        btns.append('<span style="color:#aaa;font-size:0.85rem;font-style:italic">Sem ações disponíveis.</span>');
        return;
    }

    next.forEach(s => {
        const label = STATUS_LABELS[s] || s;
        const color = s === 'cancelled' ? '#e74c3c' : '#1a1a2e';
        const btn = $(`<button class="btn-sm" style="background:${color}">${label}</button>`);
        btn.on('click', function () {
            if (s === 'cancelled' && !confirm('Cancelar esta encomenda?')) return;
            $(this).prop('disabled', true);
            apiFetch('PATCH', '/orders/' + orderId + '/status', { status: s }).done(function () {
                flash('Estado atualizado.');
                loadOrder();
            }).fail(xhr => {
                flash(xhr.responseJSON?.message || 'Erro ao atualizar estado.', true);
                btn.prop('disabled', false);
            });
        });
        btns.append(btn);
    });
}
</script>
@endsection
