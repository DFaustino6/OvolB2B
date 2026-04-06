@extends('layouts.admin')

@section('title', 'Categorias')
@section('nav_categories', 'active')

@section('styles')
<style>
    .split-layout { display:grid; grid-template-columns:280px 1fr; gap:20px; align-items:start; }

    /* ── Tree panel ─────────────────────────────────── */
    .tree-panel { background:#fff; border-radius:8px; box-shadow:0 1px 6px rgba(0,0,0,.07); overflow:hidden; }
    .tree-header { padding:14px 16px; border-bottom:1px solid #f0f0f0; display:flex; justify-content:space-between; align-items:center; }
    .tree-header span { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; }
    .tree-body { padding:8px 0; min-height:200px; }
    .tree-empty { padding:20px 16px; color:#aaa; font-size:0.85rem; font-style:italic; }

    .tree-node { user-select:none; }
    .tree-item {
        display:flex; align-items:center; gap:6px;
        padding:7px 12px; cursor:pointer; font-size:0.87rem; color:#333;
        border-left:3px solid transparent;
        transition:background 0.1s;
    }
    .tree-item:hover  { background:#f5f7ff; }
    .tree-item.active { background:#eef2ff; color:#1a1a2e; font-weight:bold; border-left-color:#4f8ef7; }
    .tree-toggle { width:16px; height:16px; display:flex; align-items:center; justify-content:center; color:#bbb; font-size:0.75rem; flex-shrink:0; cursor:pointer; }
    .tree-toggle.has-children { color:#666; }
    .tree-toggle.has-children:hover { color:#333; }
    .tree-children { padding-left:20px; }
    .tree-children.collapsed { display:none; }

    /* ── Form panel ─────────────────────────────────── */
    .form-panel { background:#fff; border-radius:8px; padding:28px 32px; box-shadow:0 1px 6px rgba(0,0,0,.07); }
    .form-panel-title { font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#999; margin-bottom:20px; padding-bottom:10px; border-bottom:1px solid #f0f0f0; }
    .field-error { color:#e74c3c; font-size:0.8rem; margin-top:4px; display:none; }
    .form-actions { display:flex; gap:10px; justify-content:space-between; align-items:center; margin-top:24px; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head" style="margin-bottom:20px">
        <h2>Categorias</h2>
    </div>

    <div class="split-layout">

        {{-- ── Tree ──────────────────────────────────────── --}}
        <div class="tree-panel">
            <div class="tree-header">
                <span>Hierarquia</span>
                <button class="btn-sm" id="new-btn">+ Nova</button>
            </div>
            <div class="tree-body" id="tree-body">
                <div class="tree-empty">A carregar...</div>
            </div>
        </div>

        {{-- ── Form ──────────────────────────────────────── --}}
        <div class="form-panel" id="form-panel">
            <div class="form-panel-title" id="form-title">Nova Categoria</div>

            <div class="form-group">
                <label>Nome *</label>
                <input type="text" id="c-name" placeholder="Papel de Escritório">
                <div class="field-error" id="err-name"></div>
            </div>

            <div class="form-group">
                <label>Categoria Pai</label>
                <select id="c-parent">
                    <option value="">— Sem pai (raiz) —</option>
                </select>
            </div>

            <div class="form-actions">
                <button class="btn-danger" id="delete-btn" style="display:none">Apagar</button>
                <div style="display:flex;gap:10px;margin-left:auto">
                    <button class="btn-secondary" id="cancel-btn">Cancelar</button>
                    <button class="btn-primary" id="save-btn">Criar Categoria</button>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
let allCategories = [];
let editingId     = null;

function pageInit() {
    loadTree();
    resetForm();
}

// ── Load & render tree ──────────────────────────────────────────────────────

function loadTree() {
    apiFetch('GET', '/categories').done(function (cats) {
        allCategories = cats;
        renderTree(cats);
        refreshParentDropdown(null);
    }).fail(() => flash('Erro ao carregar categorias.', true));
}

function buildTree(cats) {
    const map  = {};
    const roots = [];

    cats.forEach(c => { map[c.id] = { ...c, children: [] }; });
    cats.forEach(c => {
        if (c.parent_id && map[c.parent_id]) {
            map[c.parent_id].children.push(map[c.id]);
        } else {
            roots.push(map[c.id]);
        }
    });

    return roots;
}

function renderTree(cats) {
    const body = $('#tree-body').empty();

    if (!cats.length) {
        body.append('<div class="tree-empty">Nenhuma categoria. Crie a primeira →</div>');
        return;
    }

    const roots = buildTree(cats);
    roots.forEach(node => body.append(renderNode(node)));
}

function renderNode(node) {
    const hasChildren = node.children && node.children.length > 0;
    const toggleIcon  = hasChildren ? '▾' : '·';
    const toggleClass = hasChildren ? 'has-children' : '';

    const $wrap = $('<div class="tree-node"></div>');
    const $item = $(`
        <div class="tree-item" data-id="${node.id}">
            <span class="tree-toggle ${toggleClass}">${toggleIcon}</span>
            <span class="tree-label">${node.name}</span>
        </div>
    `);

    $item.on('click', function (e) {
        if ($(e.target).hasClass('tree-toggle') && hasChildren) {
            $(this).siblings('.tree-children').toggleClass('collapsed');
            return;
        }
        selectCategory(node.id);
    });

    $wrap.append($item);

    if (hasChildren) {
        const $children = $('<div class="tree-children"></div>');
        node.children.forEach(child => $children.append(renderNode(child)));
        $wrap.append($children);
    }

    return $wrap;
}

function setActiveNode(id) {
    $('.tree-item').removeClass('active');
    if (id) {
        $(`.tree-item[data-id="${id}"]`).addClass('active');
        // Expand parents
        $(`.tree-item[data-id="${id}"]`).parents('.tree-children').removeClass('collapsed');
    }
}

// ── Form state ──────────────────────────────────────────────────────────────

function selectCategory(id) {
    const cat = allCategories.find(c => c.id === id);
    if (!cat) return;

    editingId = id;
    setActiveNode(id);

    $('#form-title').text('Editar Categoria');
    $('#c-name').val(cat.name);
    $('#save-btn').text('Guardar Alterações');
    $('#delete-btn').show();

    refreshParentDropdown(id);
    $('#c-parent').val(cat.parent_id || '');
}

function resetForm() {
    editingId = null;
    setActiveNode(null);

    $('#form-title').text('Nova Categoria');
    $('#c-name').val('').focus();
    $('#save-btn').text('Criar Categoria');
    $('#delete-btn').hide();
    $('.field-error').hide();

    refreshParentDropdown(null);
    $('#c-parent').val('');
}

function refreshParentDropdown(excludeId) {
    const $sel = $('#c-parent').empty().append('<option value="">— Sem pai (raiz) —</option>');
    allCategories
        .filter(c => c.id !== excludeId)
        .forEach(c => $sel.append(`<option value="${c.id}">${c.name}</option>`));
}

// ── Actions ─────────────────────────────────────────────────────────────────

$('#new-btn').on('click', resetForm);
$('#cancel-btn').on('click', resetForm);

$('#save-btn').on('click', function () {
    $('.field-error').hide();

    const name     = $('#c-name').val().trim();
    const parentId = $('#c-parent').val() || null;

    if (!name) { $('#err-name').text('Nome obrigatório.').show(); return; }

    const payload = { name, parent_id: parentId };
    $(this).prop('disabled', true);

    if (editingId) {
        apiFetch('PATCH', '/categories/' + editingId, payload).done(function () {
            flash('Categoria atualizada.');
            loadTree();
            // Keep form open with updated data
            setTimeout(() => setActiveNode(editingId), 200);
        }).fail(handleFail)
          .always(() => $('#save-btn').prop('disabled', false));
    } else {
        apiFetch('POST', '/categories', payload).done(function (res) {
            flash('Categoria criada.');
            const newId = res.data?.id;
            loadTree();
            setTimeout(() => { if (newId) selectCategory(newId); else resetForm(); }, 200);
        }).fail(handleFail)
          .always(() => $('#save-btn').prop('disabled', false));
    }
});

$('#delete-btn').on('click', function () {
    const cat  = allCategories.find(c => c.id === editingId);
    const name = cat ? cat.name : '#' + editingId;

    if (!confirm(`Apagar "${name}"? Os produtos desta categoria não serão apagados.`)) return;

    $(this).prop('disabled', true).text('A apagar...');

    apiFetch('DELETE', '/categories/' + editingId).done(function () {
        flash('Categoria apagada.');
        resetForm();
        loadTree();
    }).fail(xhr => {
        flash(xhr.responseJSON?.message || 'Erro ao apagar.', true);
        $('#delete-btn').prop('disabled', false).text('Apagar');
    });
});

function handleFail(xhr) {
    const errors = xhr.responseJSON?.errors || {};
    if (errors.name) $('#err-name').text(errors.name[0]).show();
    flash(xhr.responseJSON?.message || 'Erro ao guardar.', true);
}
</script>
@endsection
