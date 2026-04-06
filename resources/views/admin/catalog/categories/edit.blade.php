@extends('layouts.admin')

@section('title', 'Editar Categoria')
@section('nav_categories', 'active')

@section('styles')
<style>
    .form-card { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); max-width:500px; }
    .form-section-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
    .cat-nav { display:flex; gap:8px; margin-bottom:16px; }
    .cat-nav a { font-size:0.85rem; color:#555; text-decoration:none; padding:5px 12px; border-radius:4px; background:#fff; border:1px solid #e0e0e0; }
    .cat-nav a.active, .cat-nav a:hover { background:#1a1a2e; color:#fff; border-color:#1a1a2e; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <div>
            <div class="cat-nav">
                <a href="{{ url('/admin/catalog/products') }}">Produtos</a>
                <a href="{{ url('/admin/catalog/categories') }}" class="active">Categorias</a>
            </div>
            <h2 style="margin-top:4px">Editar Categoria <span id="page-title" style="color:#999;font-weight:normal"></span></h2>
        </div>
    </div>

    <div id="loading" style="color:#bbb;padding:40px;text-align:center">A carregar...</div>

    <div id="form-wrap" style="display:none">
        <div class="form-card">
            <div class="form-section-title">Dados da Categoria</div>

            <div class="form-group">
                <label>Nome *</label>
                <input type="text" id="c-name">
                <div class="field-error" id="err-name"></div>
            </div>

            <div class="form-group">
                <label>Categoria Pai</label>
                <select id="c-parent">
                    <option value="">— Sem pai (raiz) —</option>
                </select>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:24px">
                <a href="{{ url('/admin/catalog/categories') }}" class="btn-secondary">Cancelar</a>
                <button class="btn-primary" id="save-btn">Guardar Alterações</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const categoryId = window.location.pathname.split('/')[4];

function pageInit() {
    $.when(
        apiFetch('GET', '/categories'),
        apiFetch('GET', '/categories/' + categoryId)
    ).done(function (allRes, catRes) {
        const all = allRes[0];
        const c   = catRes[0].data ?? catRes[0];

        $('#page-title').text('— ' + c.name);
        $('#c-name').val(c.name);

        // Populate parent dropdown (exclude self)
        all.filter(x => x.id !== c.id).forEach(x => {
            const sel = c.parent_id === x.id ? 'selected' : '';
            $('#c-parent').append(`<option value="${x.id}" ${sel}>${x.name}</option>`);
        });

        $('#loading').hide();
        $('#form-wrap').show();
    }).fail(() => flash('Erro ao carregar categoria.', true));
}

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const payload = {
        name:      $('#c-name').val().trim(),
        parent_id: $('#c-parent').val() || null,
    };

    if (!payload.name) { $('#err-name').text('Nome obrigatório.').show(); return; }

    $(this).prop('disabled', true).text('A guardar...');

    apiFetch('PATCH', '/categories/' + categoryId, payload).done(function () {
        flash('Categoria atualizada com sucesso.');
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.name) $('#err-name').text(errors.name[0]).show();
        flash(xhr.responseJSON?.message || 'Erro ao guardar.', true);
    }).always(() => $('#save-btn').prop('disabled', false).text('Guardar Alterações'));
});
</script>
@endsection
