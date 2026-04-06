@extends('layouts.admin')

@section('title', 'Editar Cliente')
@section('nav_customers', 'active')

@section('styles')
<style>
    .form-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); max-width:600px; }
    .form-section { margin-bottom:28px; }
    .form-section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
    .info-box { display:grid; grid-template-columns:repeat(2,1fr); gap:14px; padding:16px; background:#f9f9f9; border-radius:6px; }
    .info-box .label { font-size:0.75rem; color:#999; margin-bottom:3px; }
    .info-box .value { font-size:0.9rem; font-weight:bold; color:#1a1a2e; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/admin/customers') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← Clientes</a>
            <h2 style="margin-top:4px">Editar Cliente <span id="page-title" style="color:#999;font-weight:normal"></span></h2>
        </div>
    </div>

    <div id="loading" style="color:#bbb;padding:40px;text-align:center">A carregar...</div>

    <div id="form-wrap" style="display:none">
        <div class="form-card">
            <div class="form-section">
                <div class="form-section-title">Dados Pessoais</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Primeiro Nome *</label>
                        <input type="text" id="cu-first-name">
                        <div class="field-error" id="err-first-name"></div>
                    </div>
                    <div class="form-group">
                        <label>Apelido *</label>
                        <input type="text" id="cu-last-name">
                        <div class="field-error" id="err-last-name"></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" id="cu-email">
                    <div class="field-error" id="err-email"></div>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section-title">Empresa Associada</div>
                <div>
                    <div>
                    <div class="info-box" id="company-info">
                        <div><div class="label">Nome</div><div class="value" id="info-company-name">—</div></div>
                        <div><div class="label">Grupo</div><div class="value" id="info-company-group">—</div></div>
                        <div><div class="label">Limite de Crédito</div><div class="value" id="info-credit-limit">—</div></div>
                        <div><div class="label">Prazo Pagamento</div><div class="value" id="info-payment-days">—</div></div>
                    </div>
                    <a id="edit-company-link" href="#" class="btn-sm" style="display:inline-block;margin-top:10px">Editar empresa →</a>
                </div>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end">
                <a href="{{ url('/admin/customers') }}" class="btn-secondary">Cancelar</a>
                <button class="btn-primary" id="save-btn">Guardar Alterações</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const customerId = window.location.pathname.split('/')[3];

function pageInit() {
    apiFetch('GET', '/customers/' + customerId).done(function (res) {
        const cu      = res.data ?? res;
        const company = cu.company || null;
        const credit  = company?.credit || null;

        $('#page-title').text('— ' + cu.name);
        $('#cu-first-name').val(cu.first_name);
        $('#cu-last-name').val(cu.last_name);
        $('#cu-email').val(cu.email);
        if (company) {
            $('#info-company-name').text(company.name);
            $('#info-company-group').text(company.group || '—');
            $('#info-credit-limit').text(credit ? fmt(credit.credit_limit) : '—');
            $('#info-payment-days').text(credit ? credit.payment_days + ' dias' : '—');
            $('#edit-company-link').attr('href', '/admin/companies/' + company.id + '/edit');
        } else {
            $('#company-info').html('<div style="color:#aaa;font-style:italic;font-size:0.85rem">Sem empresa associada.</div>');
            $('#edit-company-link').hide();
        }

        $('#loading').hide();
        $('#form-wrap').show();
    }).fail(() => flash('Erro ao carregar cliente.', true));
}

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const payload = {
        first_name: $('#cu-first-name').val().trim(),
        last_name:  $('#cu-last-name').val().trim(),
        email:      $('#cu-email').val().trim(),
    };

    let valid = true;
    if (!payload.first_name) { $('#err-first-name').text('Campo obrigatório.').show(); valid = false; }
    if (!payload.last_name)  { $('#err-last-name').text('Campo obrigatório.').show();  valid = false; }
    if (!payload.email)      { $('#err-email').text('Email obrigatório.').show();       valid = false; }
    if (!valid) return;

    $(this).prop('disabled', true).text('A guardar...');

    apiFetch('PATCH', '/customers/' + customerId, payload).done(function () {
        flash('Cliente atualizado com sucesso.');
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.first_name) $('#err-first-name').text(errors.first_name[0]).show();
        if (errors.last_name)  $('#err-last-name').text(errors.last_name[0]).show();
        if (errors.email)      $('#err-email').text(errors.email[0]).show();
        flash(xhr.responseJSON?.message || 'Erro ao guardar.', true);
    }).always(() => $('#save-btn').prop('disabled', false).text('Guardar Alterações'));
});

$('#delete-btn').on('click', function () {
    const name = $('#cu-first-name').val() + ' ' + $('#cu-last-name').val();
    if (!confirm(`Apagar "${name.trim()}"? Esta acção não pode ser desfeita.`)) return;

    $(this).prop('disabled', true).text('A apagar...');

    apiFetch('DELETE', '/customers/' + customerId).done(function () {
        window.location.href = '/admin/customers';
    }).fail(xhr => {
        flash(xhr.responseJSON?.message || 'Erro ao apagar.', true);
        $('#delete-btn').prop('disabled', false).text('Apagar Cliente');
    });
});
</script>
@endsection
