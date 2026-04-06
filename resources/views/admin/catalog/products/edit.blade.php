@extends('layouts.admin')

@section('title', 'Editar Produto')
@section('nav_products', 'active')

@section('styles')
<style>
    .form-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); max-width:700px; }
    .form-section { margin-bottom:28px; }
    .form-section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
    .toggle-wrap { display:flex; align-items:center; gap:10px; }
    .switch { position:relative; display:inline-block; width:44px; height:24px; flex-shrink:0; }
    .switch input { opacity:0; width:0; height:0; }
    .slider { position:absolute; cursor:pointer; inset:0; background:#ccc; border-radius:24px; transition:.2s; }
    .slider:before { position:absolute; content:""; height:18px; width:18px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:.2s; }
    input:checked + .slider { background:#27ae60; }
    input:checked + .slider:before { transform:translateX(20px); }

    .tier-table { width:100%; border-collapse:collapse; font-size:0.85rem; margin-bottom:12px; }
    .tier-table th { background:#f9f9f9; padding:7px 10px; text-align:left; font-size:0.78rem; color:#888; border-bottom:2px solid #f0f0f0; }
    .tier-table td { padding:8px 10px; border-bottom:1px solid #f5f5f5; }
    .tier-table tr:last-child td { border-bottom:none; }

    .modal-backdrop { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:500; align-items:center; justify-content:center; }
    .modal-backdrop.open { display:flex; }
    .modal-box { background:#fff; border-radius:8px; padding:28px 32px; width:380px; box-shadow:0 8px 32px rgba(0,0,0,.2); }
    .modal-title { font-size:0.95rem; font-weight:bold; color:#1a1a2e; margin-bottom:20px; }
    .modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:20px; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/admin/catalog/products') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← Produtos</a>
            <h2 style="margin-top:4px">Editar Produto <span id="page-title" style="color:#999;font-weight:normal"></span></h2>
        </div>
    </div>

    <div id="loading" style="color:#bbb;padding:40px;text-align:center">A carregar...</div>

    <div id="form-wrap" style="display:none">
        <div class="form-card">
            <div class="form-section">
                <div class="form-section-title">Dados do Produto</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>SKU *</label>
                        <input type="text" id="p-sku">
                        <div class="field-error" id="err-sku"></div>
                    </div>
                    <div class="form-group">
                        <label>Nome *</label>
                        <input type="text" id="p-name">
                        <div class="field-error" id="err-name"></div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Preço Base (€) *</label>
                        <input type="number" id="p-price" min="0" step="0.01">
                        <div class="field-error" id="err-price"></div>
                    </div>
                    <div class="form-group">
                        <label>Stock (unidades)</label>
                        <input type="number" id="p-qty" min="0">
                    </div>
                </div>
                <div class="form-group" style="margin-top:8px">
                    <div class="toggle-wrap">
                        <label class="switch">
                            <input type="checkbox" id="p-active">
                            <span class="slider"></span>
                        </label>
                        <label for="p-active" style="font-size:0.88rem;cursor:pointer;color:#555">Ativo (visível no catálogo)</label>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section-title" style="display:flex;justify-content:space-between;align-items:center">
                    <span>Preços por Grupo</span>
                    <button type="button" class="btn-sm" id="add-tier-btn">+ Adicionar</button>
                </div>
                <table class="tier-table" id="tier-table" style="display:none">
                    <thead><tr><th>Grupo</th><th>Preço (€)</th><th></th></tr></thead>
                    <tbody id="tier-body"></tbody>
                </table>
                <div id="tier-empty" style="font-size:0.84rem;color:#bbb;font-style:italic">Sem preços por grupo definidos.</div>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end">
                <a href="{{ url('/admin/catalog/products') }}" class="btn-secondary">Cancelar</a>
                <button class="btn-primary" id="save-btn">Guardar Alterações</button>
            </div>
        </div>
    </div>
</div>

{{-- Tier price modal --}}
<div class="modal-backdrop" id="tier-modal">
    <div class="modal-box">
        <div class="modal-title">Preço por Grupo</div>
        <div class="form-group">
            <label>Grupo de Cliente</label>
            <select id="m-group" style="width:100%;padding:9px 11px;border:1px solid #ddd;border-radius:4px;font-size:0.88rem">
                <option value="">Selecionar grupo...</option>
            </select>
        </div>
        <div class="form-group">
            <label>Preço (€)</label>
            <input type="number" id="m-price" min="0" step="0.01" style="width:100%;padding:9px 11px;border:1px solid #ddd;border-radius:4px;font-size:0.88rem">
        </div>
        <div class="modal-actions">
            <button class="btn-secondary" id="m-cancel">Cancelar</button>
            <button class="btn-primary" id="m-save">Guardar</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const productId = window.location.pathname.split('/')[4];
let allGroups = [];
let tiers = []; // [{group_id, group_code, price}]

function pageInit() {
    $.when(
        apiFetch('GET', '/customer-groups'),
        apiFetch('GET', '/products/' + productId)
    ).done(function (groupRes, prodRes) {
        allGroups = Array.isArray(groupRes[0]) ? groupRes[0] : (groupRes[0].data || []);
        allGroups.forEach(g => $('#m-group').append(`<option value="${g.id}">${g.code}</option>`));

        const p = prodRes[0].data ?? prodRes[0];
        $('#page-title').text('— ' + p.name);
        $('#p-sku').val(p.sku);
        $('#p-name').val(p.name);
        $('#p-price').val(parseFloat(p.base_price).toFixed(2));
        $('#p-qty').val(p.qty);
        $('#p-active').prop('checked', p.is_active !== false);

        // Load existing tier prices
        if (p.prices && p.prices.length) {
            p.prices.forEach(pr => {
                const group = allGroups.find(g => g.code === pr.group);
                if (group) tiers.push({ group_id: group.id, group_code: group.code, price: parseFloat(pr.price) });
            });
            renderTiers();
        }

        $('#loading').hide();
        $('#form-wrap').show();
    }).fail(() => flash('Erro ao carregar produto.', true));
}

function renderTiers() {
    const $body = $('#tier-body').empty();
    if (!tiers.length) {
        $('#tier-table').hide();
        $('#tier-empty').show();
        return;
    }
    $('#tier-empty').hide();
    $('#tier-table').show();
    tiers.forEach((t, i) => {
        $body.append(`
            <tr>
                <td>${t.group_code}</td>
                <td>€ ${parseFloat(t.price).toFixed(2)}</td>
                <td><button class="btn-danger" data-i="${i}">×</button></td>
            </tr>
        `);
    });
    $body.find('.btn-danger').on('click', function () {
        tiers.splice(parseInt($(this).data('i')), 1);
        renderTiers();
    });
}

$('#add-tier-btn').on('click', function () {
    $('#m-group').val('');
    $('#m-price').val('');
    $('#tier-modal').addClass('open');
});

$('#m-cancel').on('click', () => $('#tier-modal').removeClass('open'));

$('#tier-modal').on('click', function (e) {
    if ($(e.target).is('#tier-modal')) $(this).removeClass('open');
});

$('#m-save').on('click', function () {
    const groupId   = parseInt($('#m-group').val());
    const groupCode = $('#m-group option:selected').text();
    const price     = parseFloat($('#m-price').val());

    if (!groupId || isNaN(price) || price < 0) {
        flash('Selecione um grupo e insira um preço válido.', true);
        return;
    }

    const existing = tiers.findIndex(t => t.group_id === groupId);
    if (existing >= 0) tiers[existing].price = price;
    else tiers.push({ group_id: groupId, group_code: groupCode, price });

    renderTiers();
    $('#tier-modal').removeClass('open');
});

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const payload = {
        sku:        $('#p-sku').val().trim(),
        name:       $('#p-name').val().trim(),
        base_price: parseFloat($('#p-price').val()) || 0,
        qty:        parseInt($('#p-qty').val()) || 0,
        is_active:  $('#p-active').is(':checked'),
    };

    let valid = true;
    if (!payload.sku)  { $('#err-sku').text('SKU obrigatório.').show();  valid = false; }
    if (!payload.name) { $('#err-name').text('Nome obrigatório.').show(); valid = false; }
    if (!valid) return;

    $(this).prop('disabled', true).text('A guardar...');

    // Save product + sync all tier prices
    apiFetch('PATCH', '/products/' + productId, payload).done(function () {
        apiFetch('PUT', '/products/' + productId + '/prices', { prices: tiers.map(t => ({ customer_group_id: t.group_id, price: t.price })) })
            .always(function () {
                flash('Produto atualizado com sucesso.');
                $('#save-btn').prop('disabled', false).text('Guardar Alterações');
            });
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.sku)        $('#err-sku').text(errors.sku[0]).show();
        if (errors.name)       $('#err-name').text(errors.name[0]).show();
        if (errors.base_price) $('#err-price').text(errors.base_price[0]).show();
        flash(xhr.responseJSON?.message || 'Erro ao guardar.', true);
        $('#save-btn').prop('disabled', false).text('Guardar Alterações');
    });
});
</script>
@endsection
