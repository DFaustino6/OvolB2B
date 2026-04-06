@extends('layouts.admin')

@section('title', 'Grupos de Cliente')
@section('nav_groups', 'active')

@section('styles')
<style>
    .split-layout { display:grid; grid-template-columns:1fr 340px; gap:20px; align-items:start; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <h2>Grupos de Cliente</h2>
    </div>

    <div class="split-layout">

        {{-- List --}}
        <div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Empresas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="groups-body">
                    <tr><td class="loading-cell" colspan="3">A carregar...</td></tr>
                </tbody>
            </table>
        </div>

        {{-- Form --}}
        <div class="data-table" style="padding:20px 24px">
            <div id="form-title" style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.5px;color:#999;margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid #f0f0f0">
                Novo Grupo
            </div>
            <div class="form-group">
                <label>Código *</label>
                <input type="text" id="g-code" placeholder="STANDARD" style="text-transform:uppercase">
                <div class="field-error" id="err-code"></div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">
                <button class="btn-secondary" id="cancel-btn" style="display:none">Cancelar</button>
                <button class="btn-primary" id="save-btn">Criar Grupo</button>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
let editingId = null;

function pageInit() {
    loadGroups();
}

function loadGroups() {
    apiFetch('GET', '/customer-groups').done(function (res) {
        const groups = Array.isArray(res) ? res : (res.data || []);
        const $body  = $('#groups-body').empty();

        if (!groups.length) {
            $body.append('<tr><td class="empty-cell" colspan="3">Nenhum grupo criado.</td></tr>');
            return;
        }

        groups.forEach(g => {
            $body.append(`
                <tr>
                    <td><strong>${g.code}</strong></td>
                    <td style="color:#aaa;font-size:0.83rem">${g.companies_count ?? '—'}</td>
                    <td class="cell-actions">
                        <button class="btn-sm edit-btn" data-id="${g.id}" data-code="${g.code}">Editar</button>
                        <button class="btn-danger delete-btn" data-id="${g.id}" data-code="${g.code}">Apagar</button>
                    </td>
                </tr>
            `);
        });

        $body.find('.edit-btn').on('click', function () {
            editingId = parseInt($(this).data('id'));
            $('#g-code').val($(this).data('code'));
            $('#form-title').text('Editar Grupo');
            $('#save-btn').text('Guardar Alterações');
            $('#cancel-btn').show();
            $('#g-code').focus();
        });

        $body.find('.delete-btn').on('click', function () {
            const id   = parseInt($(this).data('id'));
            const code = $(this).data('code');
            if (!confirm(`Apagar grupo "${code}"?`)) return;

            apiFetch('DELETE', '/customer-groups/' + id).done(function () {
                flash('Grupo apagado.');
                loadGroups();
            }).fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao apagar.', true));
        });
    }).fail(() => flash('Erro ao carregar grupos.', true));
}

$('#g-code').on('input', function () {
    $(this).val($(this).val().toUpperCase());
});

$('#cancel-btn').on('click', function () {
    resetForm();
});

$('#save-btn').on('click', function () {
    $('#err-code').hide();
    const code = $('#g-code').val().trim().toUpperCase();

    if (!code) { $('#err-code').text('Código obrigatório.').show(); return; }

    $(this).prop('disabled', true);

    const request = editingId
        ? apiFetch('PATCH', '/customer-groups/' + editingId, { code })
        : apiFetch('POST',  '/customer-groups', { code });

    request.done(function () {
        flash(editingId ? 'Grupo atualizado.' : 'Grupo criado.');
        resetForm();
        loadGroups();
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors || {};
        if (errors.code) $('#err-code').text(errors.code[0]).show();
        else flash(xhr.responseJSON?.message || 'Erro ao guardar.', true);
    }).always(() => $('#save-btn').prop('disabled', false));
});

function resetForm() {
    editingId = null;
    $('#g-code').val('');
    $('#form-title').text('Novo Grupo');
    $('#save-btn').text('Criar Grupo');
    $('#cancel-btn').hide();
    $('#err-code').hide();
}
</script>
@endsection
