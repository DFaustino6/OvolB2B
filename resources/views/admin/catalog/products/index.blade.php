@extends('layouts.admin')

@section('title', 'Produtos')
@section('nav_products', 'active')

@section('styles')
<style>
    .filters { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
    .filters input, .filters select { padding:7px 10px; border:1px solid #ddd; border-radius:4px; font-size:0.85rem; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <h2>Produtos</h2>
        <a href="{{ url('/admin/catalog/products/create') }}" class="btn-primary">+ Novo Produto</a>
    </div>

    <div class="filters">
        <input type="text" id="f-name" placeholder="Nome ou SKU...">
        <select id="f-category">
            <option value="">Todas as categorias</option>
        </select>
        <select id="f-stock">
            <option value="">Todos (stock)</option>
            <option value="true">Em stock</option>
            <option value="false">Sem stock</option>
        </select>
        <button class="btn-sm" id="f-apply">Filtrar</button>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nome</th>
                <th>Preço Base</th>
                <th>Stock</th>
                <th>Categorias</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="products-body">
            <tr><td class="loading-cell" colspan="6">A carregar...</td></tr>
        </tbody>
    </table>

    <div id="pagination" style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px"></div>
</div>
@endsection

@section('scripts')
<script>
let currentPage = 1;

function pageInit() {
    apiFetch('GET', '/categories').done(function (cats) {
        cats.forEach(c => $('#f-category').append(`<option value="${c.id}">${c.name}</option>`));
    });

    loadProducts(1);
    $('#f-apply').on('click', () => loadProducts(1));
}

function loadProducts(page) {
    currentPage = page;
    const params = { page };
    const name  = $('#f-name').val().trim();
    const cat   = $('#f-category').val();
    const stock = $('#f-stock').val();

    if (name)  params.search = name;
    if (cat)   params.category_id = cat;
    if (stock) params.in_stock = stock;

    $('#products-body').html('<tr><td class="loading-cell" colspan="6">A carregar...</td></tr>');

    apiFetch('GET', '/products?' + $.param(params)).done(function (res) {
        const body = $('#products-body').empty();

        if (!res.data.length) {
            body.append('<tr><td class="empty-cell" colspan="6">Nenhum produto encontrado.</td></tr>');
            $('#pagination').empty();
            return;
        }

        res.data.forEach(p => {
            const cats  = (p.categories || []).map(c => c.name).join(', ') || '—';
            const stock = p.is_in_stock
                ? `<span class="badge badge-shipped">Em stock (${p.qty})</span>`
                : `<span class="badge badge-cancelled">Sem stock</span>`;

            body.append(`
                <tr>
                    <td><code>${p.sku}</code></td>
                    <td>${p.name}</td>
                    <td>€ ${p.base_price}</td>
                    <td>${stock}</td>
                    <td style="font-size:0.82rem;color:#777">${cats}</td>
                    <td class="cell-actions">
                        <a href="/admin/catalog/products/${p.id}/edit" class="btn-sm">Editar</a>
                    </td>
                </tr>
            `);
        });

        renderPagination(res.meta);
    }).fail(() => flash('Erro ao carregar produtos.', true));
}

function renderPagination(meta) {
    const pg = $('#pagination').empty();
    if (!meta || meta.last_page <= 1) return;

    for (let p = 1; p <= meta.last_page; p++) {
        const btn = $(`<button class="btn-sm" style="${p === currentPage ? 'background:#4f8ef7' : ''}">${p}</button>`);
        btn.on('click', () => loadProducts(p));
        pg.append(btn);
    }
}
</script>
@endsection
