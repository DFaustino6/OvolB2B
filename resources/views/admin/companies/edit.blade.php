@extends('layouts.admin')

@section('title', 'Editar Empresa')
@section('nav_companies', 'active')

@section('styles')
<style>
    .form-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); max-width:760px; }
    .form-section { margin-bottom:28px; }
    .form-section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
    .credit-info { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; padding:16px; background:#f9f9f9; border-radius:6px; margin-top:8px; }
    .credit-info .label { font-size:0.75rem; color:#999; margin-bottom:4px; }
    .credit-info .value { font-weight:bold; }
    .customer-row { display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f5f5f5; font-size:0.87rem; }
    .customer-row:last-child { border-bottom:none; }
    .customer-row small { color:#999; display:block; font-size:0.78rem; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/admin/companies') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← Empresas</a>
            <h2 style="margin-top:4px">Editar Empresa <span id="page-title" style="color:#999;font-weight:normal"></span></h2>
        </div>
        <a id="add-customer-link" href="#" class="btn-sm" style="display:none">+ Adicionar Cliente</a>
    </div>

    <div id="loading" style="color:#bbb;padding:40px;text-align:center">A carregar...</div>

    <div id="form-wrap" style="display:none">
        <div class="form-card">
            <div class="form-section">
                <div class="form-section-title">Dados da Empresa</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nome *</label>
                        <input type="text" id="c-name">
                        <div class="field-error" id="err-name"></div>
                    </div>
                    <div class="form-group">
                        <label>NIF</label>
                        <input type="text" id="c-nif">
                        <div class="field-error" id="err-nif"></div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Grupo de Cliente *</label>
                        <select id="c-group"><option value="">— Selecionar —</option></select>
                        <div class="field-error" id="err-group"></div>
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select id="c-status">
                            <option value="pending">Pendente</option>
                            <option value="approved">Aprovada</option>
                            <option value="rejected">Rejeitada</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Telefone</label>
                        <input type="text" id="c-telephone">
                    </div>
                    <div class="form-group">
                        <label>Admin da Empresa</label>
                        <select id="c-admin"><option value="">— Nenhum —</option></select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section-title">Morada Legal</div>
                <div class="form-group">
                    <label>Rua</label>
                    <input type="text" id="c-street">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Cidade</label>
                        <input type="text" id="c-city">
                    </div>
                    <div class="form-group">
                        <label>Código Postal</label>
                        <input type="text" id="c-postcode">
                    </div>
                    <div class="form-group">
                        <label>País</label>
                        <select id="c-country"><option value="">— Selecionar —</option></select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section-title">Condições Comerciais</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Limite de Crédito (€) *</label>
                        <input type="number" id="c-credit-limit" min="0" step="0.01">
                    </div>
                    <div class="form-group">
                        <label>Prazo de Pagamento (dias) *</label>
                        <input type="number" id="c-payment-days" min="0">
                    </div>
                </div>
                <div class="credit-info">
                    <div><div class="label">Limite Atual</div><div class="value" id="info-limit">—</div></div>
                    <div><div class="label">Crédito Usado</div><div class="value" style="color:#e74c3c" id="info-balance">—</div></div>
                    <div><div class="label">Disponível</div><div class="value" style="color:#27ae60" id="info-available">—</div></div>
                </div>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end">
                <a href="{{ url('/admin/companies') }}" class="btn-secondary">Cancelar</a>
                <button class="btn-primary" id="save-btn">Guardar Alterações</button>
            </div>
        </div>

        <div class="form-card" style="margin-top:20px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                <h3 style="font-size:0.9rem;font-weight:bold">Membros desta Empresa</h3>
            </div>
            <div id="customers-list"><div style="color:#bbb;font-size:0.85rem">A carregar...</div></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const companyId = window.location.pathname.split('/')[3];

function pageInit() {
    $.when(
        apiFetch('GET', '/customer-groups'),
        apiFetch('GET', '/countries'),
        apiFetch('GET', '/companies/' + companyId)
    ).done(function (grpRes, cntRes, compRes) {
        const groups    = grpRes[0];
        const countries = cntRes[0];
        const c         = compRes[0].data ?? compRes[0];
        const credit    = c.credit  || {};
        const addr      = c.address || {};

        groups.forEach(g    => $('#c-group').append(`<option value="${g.id}">${g.code}</option>`));
        countries.forEach(cn => $('#c-country').append(`<option value="${cn.id}">${cn.name}</option>`));

        $('#page-title').text('— ' + c.name);
        $('#add-customer-link').attr('href', '/admin/customers/create?company_id=' + c.id).show();

        $('#c-name').val(c.name);
        $('#c-nif').val(c.nif || '');
        $('#c-street').val(addr.street || '');
        $('#c-city').val(addr.city || '');
        $('#c-postcode').val(addr.postcode || '');
        $('#c-telephone').val(c.telephone || '');
        $('#c-country').val(addr.country?.id || '');

        const grp = groups.find(g => g.code === c.group);
        $('#c-group').val(grp?.id || '');

        $('#c-credit-limit').val(parseFloat(credit.credit_limit || 0).toFixed(2));
        $('#c-payment-days').val(credit.payment_days ?? 30);
        $('#c-status').val(c.status || 'pending');

        $('#info-limit').text(fmt(credit.credit_limit));
        $('#info-balance').text(fmt(credit.balance));
        $('#info-available').text(fmt(credit.available));

        $('#loading').hide();
        $('#form-wrap').show();

        loadCustomers(c.admin_customer_id);
    }).fail(() => flash('Erro ao carregar empresa.', true));
}

function loadCustomers(adminId) {
    apiFetch('GET', '/customers').done(function (res) {
        const list = $('#customers-list').empty();
        const mine = res.data.filter(cu => cu.company?.id == companyId);

        // Populate admin select
        const $adminSel = $('#c-admin').empty().append('<option value="">— Nenhum —</option>');
        mine.forEach(cu => $adminSel.append(`<option value="${cu.id}">${cu.name} (${cu.email})</option>`));
        $adminSel.val(adminId || '');

        if (!mine.length) {
            list.append('<div style="color:#aaa;font-size:0.85rem;font-style:italic">Sem clientes associados.</div>');
            return;
        }

        mine.forEach(cu => {
            const isAdmin = cu.id == adminId;
            list.append(`
                <div class="customer-row">
                    <div>
                        <strong>${cu.name}</strong>
                        <small>${cu.email}</small>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px">
                        ${isAdmin ? '<span class="badge badge-approved">Admin</span>' : ''}
                        <a href="/admin/customers/${cu.id}/edit" class="btn-sm">Editar</a>
                    </div>
                </div>
            `);
        });
    });
}

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const payload = {
        name:               $('#c-name').val().trim(),
        nif:                $('#c-nif').val().trim() || null,
        street:             $('#c-street').val().trim() || null,
        city:               $('#c-city').val().trim() || null,
        postcode:           $('#c-postcode').val().trim() || null,
        telephone:          $('#c-telephone').val().trim() || null,
        country_id:         $('#c-country').val() || null,
        customer_group_id:  $('#c-group').val() || null,
        status:             $('#c-status').val(),
        admin_customer_id:  $('#c-admin').val() || null,
        credit_limit:       parseFloat($('#c-credit-limit').val()) || 0,
        payment_days:       parseInt($('#c-payment-days').val()) || 0,
    };

    let valid = true;
    if (!payload.name)              { $('#err-name').text('Nome é obrigatório.').show();   valid = false; }
    if (!payload.customer_group_id) { $('#err-group').text('Grupo é obrigatório.').show(); valid = false; }
    if (!valid) return;

    $(this).prop('disabled', true).text('A guardar...');

    apiFetch('PATCH', '/companies/' + companyId, payload).done(function () {
        flash('Empresa atualizada com sucesso.');
        $('#info-limit').text(fmt(payload.credit_limit));
        const bal = parseFloat($('#info-balance').text().replace('€ ', '')) || 0;
        $('#info-available').text(fmt(payload.credit_limit - bal));
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.name)              $('#err-name').text(errors.name[0]).show();
        if (errors.nif)               $('#err-nif').text(errors.nif[0]).show();
        if (errors.customer_group_id) $('#err-group').text(errors.customer_group_id[0]).show();
        flash(xhr.responseJSON?.message || 'Erro ao guardar.', true);
    }).always(() => $('#save-btn').prop('disabled', false).text('Guardar Alterações'));
});
</script>
@endsection
