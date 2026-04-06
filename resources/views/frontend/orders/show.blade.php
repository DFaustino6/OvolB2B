@extends('layouts.customer')

@section('title', 'Encomenda')
@section('nav_orders', 'active')

@section('styles')
<style>
    .order-layout { display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start; }
    .order-card { background: #fff; border-radius: 8px; padding: 24px 28px; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
    .section-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #aaa; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #f0f0f0; }
    .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
    .meta-item .label { font-size: 0.75rem; color: #aaa; margin-bottom: 3px; }
    .meta-item .value { font-size: 0.92rem; font-weight: bold; color: #1a1a2e; }
    .items-table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
    .items-table th { background: #f9f9f9; padding: 8px 12px; text-align: left; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.3px; color: #888; border-bottom: 2px solid #f0f0f0; }
    .items-table td { padding: 11px 12px; border-bottom: 1px solid #f8f8f8; }
    .items-table tr:last-child td { border-bottom: none; }
    .order-total-row { display: flex; justify-content: flex-end; padding: 14px 12px 0; font-weight: bold; font-size: 0.95rem; }
    .history-row { display: flex; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f8f8f8; font-size: 0.85rem; }
    .history-row:last-child { border-bottom: none; }
    .history-time { font-size: 0.78rem; color: #bbb; }
    .sidebar-card { background: #fff; border-radius: 8px; padding: 20px; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
    .sidebar-card + .sidebar-card { margin-top: 16px; }
    .btn-submit { width: 100%; background: #27ae60; color: #fff; border: none; padding: 12px; border-radius: 4px; cursor: pointer; font-size: 0.95rem; font-weight: bold; }
    .btn-submit:hover:not(:disabled) { background: #219a52; }
    .btn-submit:disabled { opacity: 0.5; cursor: not-allowed; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/loja/encomendas') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← As Minhas Encomendas</a>
            <h1 style="margin-top:4px">Encomenda <span id="order-title" style="color:#999;font-weight:normal"></span></h1>
        </div>
    </div>

    <div id="loading" style="text-align:center;padding:40px;color:#bbb">A carregar...</div>

    <div id="wrap" style="display:none">
        <div class="order-layout">

            {{-- ── Main ────────────────────────────────────── --}}
            <div>
                <div class="order-card" style="margin-bottom:20px">
                    <div class="section-label">Resumo</div>
                    <div class="meta-grid">
                        <div class="meta-item"><div class="label">Estado</div><div class="value" id="i-status"></div></div>
                        <div class="meta-item"><div class="label">Data</div><div class="value" id="i-date"></div></div>
                    </div>
                    <div id="i-notes-wrap" style="display:none;font-size:0.87rem;color:#666;background:#f9f9f9;padding:10px 14px;border-radius:6px;margin-top:4px" id="i-notes"></div>
                </div>

                <div class="order-card">
                    <div class="section-label">Artigos</div>
                    <table class="items-table">
                        <thead>
                            <tr><th>Produto</th><th>SKU</th><th>Qtd</th><th>Preço Unit.</th><th>Subtotal</th></tr>
                        </thead>
                        <tbody id="i-items"></tbody>
                    </table>
                    <div class="order-total-row">Total: <span id="i-total" style="margin-left:12px;color:#27ae60;font-size:1.1rem"></span></div>
                </div>
            </div>

            {{-- ── Sidebar ──────────────────────────────────── --}}
            <div>
                <div class="sidebar-card" id="submit-card" style="display:none">
                    <div class="section-label">Ação</div>
                    <p style="font-size:0.84rem;color:#666;margin-bottom:14px">
                        Esta encomenda é um rascunho. Submeta-a para confirmar o stock e enviar para aprovação.
                    </p>
                    <button class="btn-submit" id="submit-btn">Submeter Encomenda</button>
                    <button class="btn-submit" id="cancel-btn" style="background:#e74c3c;margin-top:8px">Cancelar Encomenda</button>
                </div>

                <div class="sidebar-card">
                    <div class="section-label">Histórico</div>
                    <div id="i-history"></div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const orderId = window.location.pathname.split('/').pop();

function pageInit() {
    apiFetch('GET', '/orders/' + orderId).done(function (res) {
        const o = res.data ?? res;

        $('#order-title').text('#' + o.id);
        $('#i-status').html(badge(o.status, o.status_label));
        $('#i-date').text(o.created_at);
        $('#i-total').text(fmt(o.total));

        if (o.notes) {
            $('#i-notes-wrap').text(o.notes).show();
        }

        // Items
        const tbody = $('#i-items').empty();
        (o.items || []).forEach(item => {
            tbody.append(`
                <tr>
                    <td><strong>${item.name}</strong></td>
                    <td style="color:#aaa;font-size:0.82rem">${item.sku}</td>
                    <td>${item.quantity}</td>
                    <td>${fmt(item.price)}</td>
                    <td><strong>${fmt(item.row_total)}</strong></td>
                </tr>
            `);
        });

        // History
        const hist = $('#i-history').empty();
        (o.status_history || []).forEach(h => {
            hist.append(`
                <div class="history-row">
                    ${badge(h.status, h.status_label)}
                    <span class="history-time">${h.created_at}</span>
                </div>
            `);
        });

        // Show or hide the draft action card based on current status
        if (o.status === 'draft') {
            $('#submit-card').show();
            $('#submit-btn').prop('disabled', false).text('Submeter Encomenda');
            $('#cancel-btn').prop('disabled', false).text('Cancelar Encomenda');
        } else {
            $('#submit-card').hide();
        }

        $('#loading').hide();
        $('#wrap').show();
    }).fail(() => flash('Erro ao carregar encomenda.', true));
}

$('#submit-btn').on('click', function () {
    if (!confirm('Submeter esta encomenda? O stock será reservado.')) return;
    $('#submit-btn, #cancel-btn').prop('disabled', true);
    $('#submit-btn').text('A submeter...');

    apiFetch('POST', '/orders/' + orderId + '/submit').done(function () {
        flash('Encomenda submetida com sucesso!');
        pageInit();
    }).fail(function (xhr) {
        flash(xhr.responseJSON?.message || 'Erro ao submeter.', true);
        pageInit();
    });
});

$('#cancel-btn').on('click', function () {
    if (!confirm('Cancelar esta encomenda? Esta ação não pode ser desfeita.')) return;
    $('#submit-btn, #cancel-btn').prop('disabled', true);
    $('#cancel-btn').text('A cancelar...');

    apiFetch('DELETE', '/orders/' + orderId).done(function () {
        flash('Encomenda cancelada.');
        setTimeout(() => window.location.href = '/loja/encomendas', 1200);
    }).fail(function (xhr) {
        flash(xhr.responseJSON?.message || 'Erro ao cancelar.', true);
        pageInit();
    });
});

// Called by layout when a Socket.io event arrives for this customer
function onOrderStatusUpdated(data) {
    if (parseInt(data.order_id) !== parseInt(orderId)) return;
    $('#i-status').html(badge(data.status, data.status_label));
    flash('Estado atualizado: ' + (data.status_label || data.status));
    $('#submit-card').hide();
}
</script>
@endsection
