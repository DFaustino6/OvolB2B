@extends('layouts.admin')

@section('title', 'Novo Cliente')
@section('nav_customers', 'active')

@section('styles')
<style>
    .form-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); max-width:600px; }
    .form-section { margin-bottom:28px; }
    .form-section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
    .password-notice { background:#fffde7; border:1px solid #f9e500; border-radius:6px; padding:12px 16px; font-size:0.85rem; color:#7d6608; margin-bottom:20px; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <a href="{{ url('/admin/customers') }}" style="color:#999;font-size:0.85rem;text-decoration:none">← Clientes</a>
            <h2 style="margin-top:4px">Novo Cliente</h2>
        </div>
    </div>
    
    <div class="form-card">
        <div class="form-section">
            <div class="form-section-title">Dados Pessoais</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Primeiro Nome *</label>
                    <input type="text" id="cu-first-name" placeholder="João">
                    <div class="field-error" id="err-first-name"></div>
                </div>
                <div class="form-group">
                    <label>Apelido *</label>
                    <input type="text" id="cu-last-name" placeholder="Silva">
                    <div class="field-error" id="err-last-name"></div>
                </div>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" id="cu-email" placeholder="joao.silva@empresa.pt">
                <div class="field-error" id="err-email"></div>
            </div>
        </div>

        <div class="form-section">
            <div class="form-section-title">Empresa & Acesso</div>
            <div class="form-row">
                <div class="form-group">
                    <label>Empresa *</label>
                    <select id="cu-company"><option value="">— Selecionar —</option></select>
                    <div class="field-error" id="err-company"></div>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end">
            <a href="{{ url('/admin/customers') }}" class="btn-secondary">Cancelar</a>
            <button class="btn-primary" id="save-btn">Criar Cliente</button>
        </div>
    </div>

    {{-- Password modal (shown once after creation) --}}
    <div id="pw-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
        <div style="background:#fff;border-radius:8px;padding:32px;max-width:360px;width:100%;text-align:center;box-shadow:0 4px 24px rgba(0,0,0,.2)">
            <h3 style="margin-bottom:12px">Cliente Criado!</h3>
            <p style="font-size:0.87rem;color:#666;margin-bottom:16px">
                Password gerada — guarde-a agora, não será mostrada novamente:
            </p>
            <div id="pw-display" style="font-size:1.6rem;font-weight:bold;letter-spacing:3px;color:#1a1a2e;background:#f4f4f4;padding:14px;border-radius:6px;margin-bottom:20px"></div>
            <button class="btn-primary" id="pw-close" style="width:100%">Ir para lista de clientes</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function pageInit() {
    // Pre-select company if coming from company edit page
    const params     = new URLSearchParams(window.location.search);
    const preCompany = params.get('company_id');

    apiFetch('GET', '/companies').done(function (res) {
        res.data.forEach(c => {
            const opt = $(`<option value="${c.id}">${c.name}</option>`);
            if (c.id == preCompany) opt.prop('selected', true);
            $('#cu-company').append(opt);
        });
    });
}

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const payload = {
        first_name: $('#cu-first-name').val().trim(),
        last_name:  $('#cu-last-name').val().trim(),
        email:      $('#cu-email').val().trim(),
        company_id: $('#cu-company').val(),
    };

    let valid = true;
    if (!payload.first_name) { $('#err-first-name').text('Campo obrigatório.').show(); valid = false; }
    if (!payload.last_name)  { $('#err-last-name').text('Campo obrigatório.').show();  valid = false; }
    if (!payload.email)      { $('#err-email').text('Email obrigatório.').show();       valid = false; }
    if (!payload.company_id) { $('#err-company').text('Selecione uma empresa.').show(); valid = false; }
    if (!valid) return;

    $(this).prop('disabled', true).text('A guardar...');

    apiFetch('POST', '/customers', payload).done(function (res) {
        if (res.generated_password) {
            $('#pw-display').text(res.generated_password);
            $('#pw-overlay').css('display', 'flex');
        } else {
            window.location.href = '/admin/customers';
        }
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.first_name) $('#err-first-name').text(errors.first_name[0]).show();
        if (errors.last_name)  $('#err-last-name').text(errors.last_name[0]).show();
        if (errors.email)      $('#err-email').text(errors.email[0]).show();
        if (errors.company_id) $('#err-company').text(errors.company_id[0]).show();
        flash(xhr.responseJSON?.message || 'Erro ao criar cliente.', true);
        $('#save-btn').prop('disabled', false).text('Criar Cliente');
    });
});

$('#pw-close').on('click', function () {
    window.location.href = '/admin/customers';
});
</script>
@endsection
