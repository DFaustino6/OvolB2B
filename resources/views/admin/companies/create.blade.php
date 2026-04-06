@extends('layouts.admin')

@section('title', 'Nova Empresa')
@section('nav_companies', 'active')

@section('styles')
<style>
    .form-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); max-width:760px; }
    .form-section { margin-bottom:28px; }
    .form-section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/admin/companies') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← Empresas</a>
            <h2 style="margin-top:4px">Nova Empresa</h2>
        </div>
    </div>

    <div class="form-card">
        <div class="form-section">
            <div class="form-section-title">Dados da Empresa</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Nome *</label>
                    <input type="text" id="c-name" placeholder="Gráfica Silva Lda">
                    <div class="field-error" id="err-name"></div>
                </div>
                <div class="form-group">
                    <label>NIF</label>
                    <input type="text" id="c-nif" placeholder="500123456">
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
                    <label>Telefone</label>
                    <input type="text" id="c-telephone" placeholder="+351 210 000 001">
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="form-section-title">Morada Legal</div>
            <div class="form-group">
                <label>Rua</label>
                <input type="text" id="c-street" placeholder="Rua da Imprensa, 10">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Cidade</label>
                    <input type="text" id="c-city" placeholder="Lisboa">
                </div>
                <div class="form-group">
                    <label>Código Postal</label>
                    <input type="text" id="c-postcode" placeholder="1000-001">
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
                    <input type="number" id="c-credit-limit" min="0" step="0.01" value="0.00">
                    <div class="field-error" id="err-credit"></div>
                </div>
                <div class="form-group">
                    <label>Prazo de Pagamento (dias) *</label>
                    <input type="number" id="c-payment-days" min="0" value="30">
                </div>
            </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end">
            <a href="{{ url('/admin/companies') }}" class="btn-secondary">Cancelar</a>
            <button class="btn-primary" id="save-btn">Criar Empresa</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function pageInit() {
    apiFetch('GET', '/customer-groups').done(function (data) {
        data.forEach(g => $('#c-group').append(`<option value="${g.id}">${g.code}</option>`));
    });
    apiFetch('GET', '/countries').done(function (data) {
        data.forEach(c => $('#c-country').append(`<option value="${c.id}">${c.name}</option>`));
    });
}

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const payload = {
        name:              $('#c-name').val().trim(),
        nif:               $('#c-nif').val().trim() || null,
        street:            $('#c-street').val().trim() || null,
        city:              $('#c-city').val().trim() || null,
        postcode:          $('#c-postcode').val().trim() || null,
        telephone:         $('#c-telephone').val().trim() || null,
        country_id:        $('#c-country').val() || null,
        customer_group_id: $('#c-group').val() || null,
        credit_limit:      parseFloat($('#c-credit-limit').val()) || 0,
        payment_days:      parseInt($('#c-payment-days').val()) || 0,
    };

    let valid = true;
    if (!payload.name)              { $('#err-name').text('Nome é obrigatório.').show();  valid = false; }
    if (!payload.customer_group_id) { $('#err-group').text('Grupo é obrigatório.').show(); valid = false; }
    if (!valid) return;

    $(this).prop('disabled', true).text('A guardar...');

    apiFetch('POST', '/companies', payload).done(function () {
        window.location.href = '/admin/companies';
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.name)              $('#err-name').text(errors.name[0]).show();
        if (errors.nif)               $('#err-nif').text(errors.nif[0]).show();
        if (errors.customer_group_id) $('#err-group').text(errors.customer_group_id[0]).show();
        if (errors.credit_limit)      $('#err-credit').text(errors.credit_limit[0]).show();
        flash(xhr.responseJSON?.message || 'Erro ao criar empresa.', true);
        $('#save-btn').prop('disabled', false).text('Criar Empresa');
    });
});
</script>
@endsection
