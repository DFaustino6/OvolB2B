@extends('layouts.customer')

@section('title', 'Catálogo')
@section('nav_catalog', 'active')

@section('styles')
<style>
    .catalog-layout { display: grid; grid-template-columns: 220px 1fr; gap: 24px; align-items: start; }

    /* ── Sidebar filters ─────────────────────────────── */
    .filter-sidebar { background: #fff; border-radius: 8px; padding: 20px; box-shadow: 0 1px 6px rgba(0,0,0,.07); position: sticky; top: 84px; }
    .filter-sidebar h3 { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #aaa; margin-bottom: 16px; }
    .filter-group { margin-bottom: 16px; }
    .filter-group label { font-size: 0.8rem; color: #666; display: block; margin-bottom: 5px; font-weight: bold; }
    .filter-group input, .filter-group select { width: 100%; padding: 7px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem; }
    .filter-group input:focus, .filter-group select:focus { outline: none; border-color: #4f8ef7; }
    .btn-filter { width: 100%; background: #1a1a2e; color: #fff; border: none; padding: 9px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; font-weight: bold; }
    .btn-reset  { width: 100%; background: none; color: #999; border: none; padding: 7px; cursor: pointer; font-size: 0.8rem; margin-top: 6px; }
    .btn-reset:hover { color: #555; }

    /* ── Product grid ────────────────────────────────── */
    .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 16px; }

    .product-card {
        background: #fff; border-radius: 8px;
        box-shadow: 0 1px 6px rgba(0,0,0,.07);
        display: flex; flex-direction: column;
        transition: box-shadow 0.15s, transform 0.15s;
        overflow: hidden;
    }
    .product-card:hover { box-shadow: 0 4px 18px rgba(0,0,0,.12); transform: translateY(-2px); }

    .product-img-placeholder {
        background: linear-gradient(135deg, #e8eaf6, #f3f4ff);
        height: 140px; display: flex; align-items: center; justify-content: center;
        font-size: 2.5rem; color: #c5cae9;
    }
    .product-body { padding: 14px 16px; flex: 1; display: flex; flex-direction: column; gap: 8px; }
    .product-sku  { font-size: 0.72rem; color: #bbb; text-transform: uppercase; letter-spacing: 0.4px; }
    .product-name { font-size: 0.92rem; font-weight: bold; color: #1a1a2e; line-height: 1.3; }
    .product-cats { font-size: 0.75rem; color: #aaa; }
    .product-price { font-size: 1.25rem; font-weight: bold; color: #27ae60; margin-top: auto; padding-top: 8px; }
    .product-stock { font-size: 0.75rem; }
    .stock-in  { color: #27ae60; }
    .stock-out { color: #e74c3c; }

    .product-footer { padding: 12px 16px; border-top: 1px solid #f5f5f5; display: flex; gap: 8px; }
    .qty-input { width: 56px; padding: 7px 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem; text-align: center; }
    .btn-add { flex: 1; background: #1a1a2e; color: #fff; border: none; padding: 8px 10px; border-radius: 4px; cursor: pointer; font-size: 0.82rem; font-weight: bold; }
    .btn-add:hover:not(:disabled) { background: #2c2c4e; }
    .btn-add:disabled { opacity: 0.4; cursor: not-allowed; }
    .btn-add.added { background: #27ae60; }

    .catalog-empty   { grid-column: 1/-1; text-align: center; padding: 60px; color: #aaa; font-style: italic; }
    .catalog-loading { grid-column: 1/-1; text-align: center; padding: 60px; color: #bbb; }

    /* ── Pagination ──────────────────────────────────── */
    .pagination { display: flex; gap: 6px; justify-content: flex-end; margin-top: 20px; }
    .pagination button {
        border: 1px solid #ddd; background: #fff; padding: 6px 12px; border-radius: 4px;
        cursor: pointer; font-size: 0.83rem; color: #555;
    }
    .pagination button.active { background: #1a1a2e; color: #fff; border-color: #1a1a2e; }
    .pagination button:hover:not(.active) { background: #f5f5f5; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="catalog-layout">

        {{-- ── Filters ─────────────────────────────────────── --}}
        <aside class="filter-sidebar">
            <h3>Filtros</h3>

            <div class="filter-group">
                <label>Categoria</label>
                <select id="f-category">
                    <option value="">Todas</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Disponibilidade</label>
                <select id="f-stock">
                    <option value="">Todos os produtos</option>
                    <option value="true">Em stock</option>
                    <option value="false">Sem stock</option>
                </select>
            </div>

            <button class="btn-filter" id="f-apply">Pesquisar</button>
            <button class="btn-reset" id="f-reset">Limpar filtros</button>
        </aside>

        {{-- ── Product grid ─────────────────────────────────── --}}
        <div>
            <div class="page-head" style="margin-bottom:16px">
                <h1>Catálogo</h1>
                <span id="result-count" style="font-size:0.83rem;color:#aaa"></span>
            </div>

            <div class="products-grid" id="products-grid">
                <div class="catalog-loading">A carregar produtos...</div>
            </div>

            <div class="pagination" id="pagination"></div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
let currentPage = 1;
const urlCat = new URLSearchParams(window.location.search).get('category_id');

// Called by the layout's header search form
window.catalogSearch = function (q) {
    $('#header-search').val(q);
    loadProducts(1);
};

function pageInit() {
    // Pick up ?q= from URL
    const urlQ = new URLSearchParams(window.location.search).get('q');
    if (urlQ) $('#header-search').val(urlQ);

    // Load subcategories of the selected parent (from navbar click), or nothing if no parent
    apiFetch('GET', '/categories').done(function (res) {
        const allCats = Array.isArray(res) ? res : (res.data || []);

        if (urlCat) {
            // Show children of the clicked root category
            const children = allCats.filter(c => String(c.parent_id) === String(urlCat));
            if (children.length) {
                children.forEach(c => $('#f-category').append(`<option value="${c.id}">${c.name}</option>`));
                $('#f-category').closest('.filter-group').show();
            } else {
                // Root category has no children — hide the sub-filter
                $('#f-category').closest('.filter-group').hide();
            }
        } else {
            // No parent selected — hide subcategory filter entirely
            $('#f-category').closest('.filter-group').hide();
        }
    });

    loadProducts(1);

    $('#f-apply').on('click', () => loadProducts(1));
    $('#f-reset').on('click', function () {
        $('#header-search').val('');
        $('#f-category').val('');
        $('#f-stock').val('');
        loadProducts(1);
    });
}

function loadProducts(page) {
    currentPage = page;
    const params = { page, per_page: 12 };
    const name  = $('#header-search').val().trim();
    const subCat = $('#f-category').val();
    const stock = $('#f-stock').val();
    if (name)   params.search = name;
    // Use selected subcategory, otherwise fall back to root category from navbar
    if (subCat) params.category_id = subCat;
    else if (urlCat) params.category_id = urlCat;
    if (stock)  params.in_stock = stock;

    $('#products-grid').html('<div class="catalog-loading">A carregar...</div>');
    $('#pagination').empty();
    $('#result-count').text('');

    apiFetch('GET', '/products?' + $.param(params)).done(function (res) {
        renderProducts(res.data || []);

        const meta = res.meta;
        if (meta) {
            $('#result-count').text(meta.total + ' produto' + (meta.total !== 1 ? 's' : ''));
            renderPagination(meta);
        }
    }).fail(() => {
        $('#products-grid').html('<div class="catalog-empty">Erro ao carregar produtos.</div>');
    });
}

function renderProducts(products) {
    const grid = $('#products-grid').empty();

    if (!products.length) {
        grid.append('<div class="catalog-empty">Nenhum produto encontrado.</div>');
        return;
    }

    products.forEach(p => {
        const cats     = (p.categories || []).map(c => c.name).join(', ');
        const inStock  = p.is_in_stock;
        const stockHtml = inStock
            ? `<span class="product-stock stock-in">● Em stock (${p.qty} unid.)</span>`
            : `<span class="product-stock stock-out">● Sem stock</span>`;

        const inCart    = window.cart[p.id];
        const addLabel  = inCart ? `No carrinho (${inCart.quantity})` : '+ Carrinho';

        const $card = $(`
            <div class="product-card">
                <div class="product-img-placeholder">&#128230;</div>
                <div class="product-body">
                    <div class="product-sku">${p.sku}</div>
                    <div class="product-name">${p.name}</div>
                    ${cats ? `<div class="product-cats">${cats}</div>` : ''}
                    ${stockHtml}
                    <div class="product-price">${fmt(p.price)}</div>
                </div>
                <div class="product-footer">
                    <input type="number" class="qty-input" min="1" value="1">
                    <button class="btn-add ${inCart ? 'added' : ''}" ${!inStock ? 'disabled' : ''}
                        data-id="${p.id}" data-name="${p.name}" data-sku="${p.sku}" data-price="${p.price}">
                        ${inStock ? addLabel : 'Esgotado'}
                    </button>
                </div>
            </div>
        `);

        grid.append($card);
    });

    grid.find('.btn-add').on('click', function () {
        const $btn = $(this);
        if ($btn.prop('disabled')) return;

        const qty   = parseInt($btn.closest('.product-card').find('.qty-input').val()) || 1;
        const id    = parseInt($btn.data('id'));
        const name  = $btn.data('name');
        const sku   = $btn.data('sku');
        const price = parseFloat($btn.data('price'));

        addToCart({ id, name, sku, price }, qty);

        $btn.addClass('added').text(`No carrinho (${window.cart[id].quantity})`);
        flash('"' + name + '" adicionado ao carrinho.');
    });
}

function renderPagination(meta) {
    const pg = $('#pagination').empty();
    if (!meta || meta.last_page <= 1) return;

    for (let p = 1; p <= meta.last_page; p++) {
        const $btn = $(`<button>${p}</button>`);
        if (p === currentPage) $btn.addClass('active');
        $btn.on('click', () => loadProducts(p));
        pg.append($btn);
    }
}
</script>
@endsection
