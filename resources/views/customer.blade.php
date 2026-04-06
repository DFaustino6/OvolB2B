<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVOL — Portal Cliente</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; color: #333; min-height: 100vh; }

        /* ── Header ─────────────────────────────────────────── */
        header {
            background: #1a1a2e; color: #fff; padding: 0 32px; height: 56px;
            display: flex; justify-content: space-between; align-items: center;
            position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,.3);
        }
        header h1 { font-size: 1rem; letter-spacing: 1px; }
        #user-name { font-size: 0.83rem; opacity: 0.65; }
        #logout-btn {
            background: #e74c3c; color: #fff; border: none;
            padding: 6px 14px; border-radius: 4px; cursor: pointer; font-size: 0.82rem;
        }

        /* ── Login ───────────────────────────────────────────── */
        #login-section {
            max-width: 380px; margin: 80px auto; background: #fff;
            border-radius: 8px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,.1);
        }
        #login-section h2 { margin-bottom: 24px; font-size: 1.2rem; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.85rem; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 9px 11px; border: 1px solid #ddd;
            border-radius: 4px; font-size: 0.88rem;
        }
        #login-btn {
            width: 100%; padding: 10px; background: #1a1a2e; color: #fff;
            border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; margin-top: 4px;
        }
        #login-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        #login-error { color: #e74c3c; font-size: 0.83rem; margin-top: 8px; display: none; }

        /* ── App shell ───────────────────────────────────────── */
        #app { display: none; }
        .container { max-width: 1100px; margin: 0 auto; padding: 24px 16px; }

        /* ── Tabs ────────────────────────────────────────────── */
        .tabs { display: flex; gap: 2px; border-bottom: 2px solid #ddd; margin-bottom: 24px; }
        .tab-btn {
            background: none; border: none; padding: 12px 20px;
            cursor: pointer; font-size: 0.9rem; color: #666; border-bottom: 2px solid transparent;
            margin-bottom: -2px; white-space: nowrap;
        }
        .tab-btn.active { color: #1a1a2e; border-bottom-color: #1a1a2e; font-weight: bold; }
        .tab-btn .cart-badge {
            background: #e74c3c; color: #fff; border-radius: 10px; font-size: 0.7rem;
            padding: 1px 6px; margin-left: 5px; display: none;
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* ── Badges ──────────────────────────────────────────── */
        .badge {
            display: inline-block; padding: 2px 9px; border-radius: 10px;
            font-size: 0.74rem; font-weight: bold; text-transform: uppercase;
        }
        .badge-draft     { background: #ecf0f1; color: #7f8c8d; }
        .badge-submitted { background: #fef9e7; color: #f39c12; }
        .badge-approved  { background: #eaf6ff; color: #2980b9; }
        .badge-preparing { background: #f0eaff; color: #8e44ad; }
        .badge-shipped   { background: #eafaf1; color: #27ae60; }
        .badge-cancelled { background: #fdedec; color: #e74c3c; }
        .badge-stock-in  { background: #eafaf1; color: #27ae60; }
        .badge-stock-out { background: #fdedec; color: #e74c3c; }

        /* ── Flash ───────────────────────────────────────────── */
        #flash {
            position: fixed; bottom: 24px; right: 24px; z-index: 300;
            background: #2ecc71; color: #fff; padding: 12px 20px;
            border-radius: 6px; font-size: 0.87rem; display: none; box-shadow: 0 2px 8px rgba(0,0,0,.2);
        }
        #flash.error { background: #e74c3c; }

        /* ── My Account ──────────────────────────────────────── */
        .account-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
        .card h3 { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px; color: #999; margin-bottom: 16px; }
        .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f5f5f5; font-size: 0.88rem; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #888; }
        .info-value { font-weight: bold; color: #1a1a2e; }
        .credit-bar-wrap { margin-top: 12px; }
        .credit-bar-label { display: flex; justify-content: space-between; font-size: 0.8rem; color: #888; margin-bottom: 5px; }
        .credit-bar-track { background: #ecf0f1; border-radius: 6px; height: 10px; overflow: hidden; }
        .credit-bar-fill { height: 100%; border-radius: 6px; background: #2ecc71; transition: width 0.4s; }
        .credit-bar-fill.warn   { background: #f39c12; }
        .credit-bar-fill.danger { background: #e74c3c; }

        /* ── Catalog ─────────────────────────────────────────── */
        .catalog-layout { display: grid; grid-template-columns: 220px 1fr; gap: 20px; align-items: start; }
        .filter-panel { background: #fff; border-radius: 8px; padding: 18px; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
        .filter-panel h3 { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #999; margin-bottom: 14px; }
        .filter-panel input, .filter-panel select { width: 100%; padding: 7px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.85rem; margin-bottom: 10px; }
        .filter-panel label { font-size: 0.82rem; color: #555; display: block; margin-bottom: 4px; }
        .btn-filter { width: 100%; background: #1a1a2e; color: #fff; border: none; padding: 8px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; }

        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px; }
        .product-card {
            background: #fff; border-radius: 8px; padding: 16px;
            box-shadow: 0 1px 6px rgba(0,0,0,.07); display: flex; flex-direction: column; gap: 10px;
        }
        .product-card .p-name { font-size: 0.9rem; font-weight: bold; color: #1a1a2e; }
        .product-card .p-sku  { font-size: 0.75rem; color: #aaa; }
        .product-card .p-price { font-size: 1.2rem; font-weight: bold; color: #27ae60; }
        .product-card .p-add { display: flex; gap: 6px; margin-top: auto; }
        .product-card .p-add input {
            width: 56px; padding: 6px 8px; border: 1px solid #ddd; border-radius: 4px;
            font-size: 0.85rem; text-align: center;
        }
        .product-card .p-add button {
            flex: 1; background: #1a1a2e; color: #fff; border: none;
            padding: 7px 10px; border-radius: 4px; cursor: pointer; font-size: 0.82rem;
        }
        .product-card .p-add button:disabled { opacity: 0.4; cursor: not-allowed; }
        .catalog-empty { grid-column: 1/-1; text-align: center; padding: 48px; color: #aaa; font-style: italic; }
        .catalog-loading { grid-column: 1/-1; text-align: center; padding: 48px; color: #bbb; }

        /* ── Cart ────────────────────────────────────────────── */
        .cart-empty { text-align: center; padding: 60px; color: #aaa; font-style: italic; font-size: 0.95rem; }
        .cart-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
        .cart-table th, .cart-table td { padding: 11px 14px; text-align: left; font-size: 0.86rem; }
        .cart-table thead { background: #1a1a2e; color: #fff; }
        .cart-table tbody tr { border-bottom: 1px solid #f0f0f0; }
        .cart-table tbody tr:last-child { border-bottom: none; }
        .cart-qty { width: 60px; padding: 5px 8px; border: 1px solid #ddd; border-radius: 4px; text-align: center; font-size: 0.85rem; }
        .cart-remove { background: none; border: none; color: #e74c3c; cursor: pointer; font-size: 0.85rem; padding: 4px 8px; }
        .cart-remove:hover { text-decoration: underline; }
        .cart-footer { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 20px; gap: 20px; }
        .cart-total-box { background: #fff; border-radius: 8px; padding: 20px 24px; box-shadow: 0 1px 6px rgba(0,0,0,.07); text-align: right; min-width: 240px; }
        .cart-total-box .total-label { font-size: 0.8rem; color: #999; text-transform: uppercase; letter-spacing: 0.4px; }
        .cart-total-box .total-value { font-size: 1.8rem; font-weight: bold; color: #1a1a2e; margin: 4px 0 16px; }
        .cart-notes { flex: 1; }
        .cart-notes textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.87rem; resize: vertical; min-height: 80px; }
        .cart-notes label { font-size: 0.82rem; color: #555; display: block; margin-bottom: 5px; }
        .btn-order { width: 100%; background: #27ae60; color: #fff; border: none; padding: 12px; border-radius: 4px; cursor: pointer; font-size: 0.95rem; font-weight: bold; }
        .btn-order:disabled { opacity: 0.5; cursor: not-allowed; }

        /* ── Orders ──────────────────────────────────────────── */
        .orders-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
        .orders-table thead { background: #1a1a2e; color: #fff; }
        .orders-table th, .orders-table td { padding: 11px 14px; text-align: left; font-size: 0.86rem; }
        .orders-table tbody tr { border-bottom: 1px solid #f0f0f0; }
        .orders-table tbody tr:last-child { border-bottom: none; }
        .orders-table tbody tr:hover { background: #f9f9f9; cursor: pointer; }

        /* ── Order detail panel ───────────────────────────────── */
        .order-detail-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 200;
            align-items: center; justify-content: center;
        }
        .order-detail-box {
            background: #fff; border-radius: 8px; padding: 28px 32px; max-width: 680px;
            width: 95%; max-height: 85vh; overflow-y: auto; box-shadow: 0 4px 24px rgba(0,0,0,.2);
        }
        .detail-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .detail-close { background: none; border: none; font-size: 1.4rem; cursor: pointer; color: #aaa; line-height: 1; }
        .detail-meta { display: flex; gap: 24px; margin-bottom: 20px; flex-wrap: wrap; }
        .detail-meta-item .label { font-size: 0.74rem; text-transform: uppercase; color: #aaa; margin-bottom: 3px; }
        .detail-meta-item .value { font-size: 0.9rem; font-weight: bold; }
        .detail-section { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.4px; color: #aaa; margin: 16px 0 8px; }
        .detail-items { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        .detail-items th { background: #f4f4f4; padding: 7px 10px; text-align: left; }
        .detail-items td { padding: 7px 10px; border-bottom: 1px solid #f5f5f5; }
        .detail-history { list-style: none; font-size: 0.85rem; }
        .detail-history li { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #f8f8f8; }
        .detail-history li:last-child { border-bottom: none; }
        .btn-submit-order {
            background: #27ae60; color: #fff; border: none; padding: 10px 20px;
            border-radius: 4px; cursor: pointer; font-size: 0.9rem; font-weight: bold;
        }
        .btn-submit-order:disabled { opacity: 0.5; cursor: not-allowed; }

        @keyframes highlight { 0% { background: #fffde7; } 100% { background: transparent; } }
        .row-updated { animation: highlight 2s ease-out; }
    </style>
</head>
<body>

<header>
    <h1>OVOL</h1>
    <div style="display:flex;align-items:center;gap:14px">
        <span id="user-name"></span>
        <button id="logout-btn" style="display:none">Sair</button>
    </div>
</header>

{{-- ── Login ────────────────────────────────────────────────── --}}
<div id="login-section">
    <h2>Entrar</h2>
    <div class="form-group">
        <label>Email</label>
        <input type="email" id="email" placeholder="email@empresa.pt" autocomplete="email">
    </div>
    <div class="form-group">
        <label>Password</label>
        <input type="password" id="password" placeholder="••••••••" autocomplete="current-password">
    </div>
    <button id="login-btn">Entrar</button>
    <p id="login-error" style="display:none;color:#e74c3c;font-size:0.83rem;margin-top:8px"></p>
</div>

{{-- ── App ──────────────────────────────────────────────────── --}}
<div id="app">
    <div class="container">

        <div class="tabs">
            <button class="tab-btn active" data-tab="account">A Minha Conta</button>
            <span id="category-tabs"></span>
            <button class="tab-btn" data-tab="cart">
                Carrinho <span class="cart-badge" id="cart-badge">0</span>
            </button>
            <button class="tab-btn" data-tab="orders">Encomendas</button>
        </div>

        {{-- ── MY ACCOUNT ─────────────────────────────────── --}}
        <div id="tab-account" class="tab-content active">
            <div class="account-grid">
                <div class="card">
                    <h3>Os Meus Dados</h3>
                    <div class="info-row"><span class="info-label">Nome</span><span class="info-value" id="acc-name"></span></div>
                    <div class="info-row"><span class="info-label">Email</span><span class="info-value" id="acc-email"></span></div>
                    <div class="info-row"><span class="info-label">Perfil</span><span class="info-value" id="acc-role"></span></div>
                </div>
                <div class="card">
                    <h3>Empresa</h3>
                    <div class="info-row"><span class="info-label">Nome</span><span class="info-value" id="acc-company-name"></span></div>
                    <div class="info-row"><span class="info-label">Grupo</span><span class="info-value" id="acc-company-group"></span></div>
                    <div class="info-row"><span class="info-label">Prazo Pagamento</span><span class="info-value" id="acc-payment-days"></span></div>
                </div>
                <div class="card" style="grid-column:1/-1">
                    <h3>Crédito Disponível</h3>
                    <div style="display:flex;gap:32px;margin-bottom:16px;flex-wrap:wrap">
                        <div><div style="font-size:0.8rem;color:#888;margin-bottom:4px">Limite</div><div style="font-size:1.4rem;font-weight:bold;color:#1a1a2e" id="acc-credit-limit">—</div></div>
                        <div><div style="font-size:0.8rem;color:#888;margin-bottom:4px">Usado</div><div style="font-size:1.4rem;font-weight:bold;color:#e74c3c" id="acc-balance">—</div></div>
                        <div><div style="font-size:0.8rem;color:#888;margin-bottom:4px">Disponível</div><div style="font-size:1.4rem;font-weight:bold;color:#27ae60" id="acc-available">—</div></div>
                    </div>
                    <div class="credit-bar-wrap">
                        <div class="credit-bar-label"><span>Utilização</span><span id="acc-usage-pct"></span></div>
                        <div class="credit-bar-track"><div class="credit-bar-fill" id="acc-credit-bar" style="width:0%"></div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── CATALOG ─────────────────────────────────────── --}}
        <div id="tab-catalog" class="tab-content">
            <div class="catalog-layout">

                <div class="filter-panel">
                    <h3>Filtros</h3>
                    <label>Pesquisar</label>
                    <input type="text" id="f-name" placeholder="Nome ou referência...">
                    <label>Categoria</label>
                    <select id="f-category">
                        <option value="">Todas</option>
                    </select>
                    <label>Stock</label>
                    <select id="f-stock">
                        <option value="">Todos</option>
                        <option value="true">Em stock</option>
                        <option value="false">Sem stock</option>
                    </select>
                    <button class="btn-filter" id="f-apply">Aplicar</button>
                </div>

                <div>
                    <div class="products-grid" id="products-grid">
                        <div class="catalog-loading">A carregar produtos...</div>
                    </div>
                    <div id="catalog-pagination" style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px"></div>
                </div>

            </div>
        </div>

        {{-- ── CART ────────────────────────────────────────── --}}
        <div id="tab-cart" class="tab-content">
            <div id="cart-empty" class="cart-empty" style="display:none">
                O seu carrinho está vazio. <a href="#" id="go-catalog" style="color:#1a1a2e">Ir ao catálogo →</a>
            </div>

            <div id="cart-content" style="display:none">
                <table class="cart-table">
                    <thead>
                        <tr><th>Produto</th><th>Preço Unit.</th><th>Qtd</th><th>Subtotal</th><th></th></tr>
                    </thead>
                    <tbody id="cart-body"></tbody>
                </table>

                <div class="cart-footer">
                    <div class="cart-notes">
                        <label>Notas para esta encomenda</label>
                        <textarea id="cart-notes" placeholder="Indicações de entrega, referências, etc."></textarea>
                    </div>
                    <div class="cart-total-box">
                        <div class="total-label">Total estimado</div>
                        <div class="total-value" id="cart-total">€ 0,00</div>
                        <button class="btn-order" id="order-btn">Criar Encomenda</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── ORDERS ──────────────────────────────────────── --}}
        <div id="tab-orders" class="tab-content">
            <div id="orders-loading" style="color:#bbb;padding:40px;text-align:center">A carregar...</div>
            <table class="orders-table" id="orders-table" style="display:none">
                <thead>
                    <tr><th>#</th><th>Estado</th><th>Total</th><th>Data</th></tr>
                </thead>
                <tbody id="orders-body"></tbody>
            </table>
            <div id="orders-empty" style="display:none;text-align:center;padding:48px;color:#aaa;font-style:italic">Sem encomendas.</div>
        </div>

    </div>
</div>

{{-- ── Order detail overlay ─────────────────────────────────── --}}
<div class="order-detail-overlay" id="detail-overlay">
    <div class="order-detail-box">
        <div class="detail-header">
            <h3 id="detail-title" style="font-size:1rem">Encomenda</h3>
            <button class="detail-close" id="detail-close">×</button>
        </div>
        <div class="detail-meta">
            <div class="detail-meta-item"><div class="label">Estado</div><div class="value" id="d-status"></div></div>
            <div class="detail-meta-item"><div class="label">Total</div><div class="value" id="d-total"></div></div>
            <div class="detail-meta-item"><div class="label">Data</div><div class="value" id="d-date"></div></div>
        </div>
        <div id="d-notes-wrap" style="display:none;margin-bottom:12px;font-size:0.87rem;color:#555" id="d-notes"></div>
        <div id="d-submit-wrap" style="display:none;margin-bottom:16px">
            <button class="btn-submit-order" id="d-submit-btn">Submeter Encomenda</button>
            <span style="font-size:0.8rem;color:#aaa;margin-left:10px">Confirma stock e envia para aprovação</span>
        </div>
        <div class="detail-section">Artigos</div>
        <table class="detail-items">
            <thead><tr><th>SKU</th><th>Produto</th><th>Qtd</th><th>Preço</th><th>Subtotal</th></tr></thead>
            <tbody id="d-items"></tbody>
        </table>
        <div class="detail-section">Histórico</div>
        <ul class="detail-history" id="d-history"></ul>
    </div>
</div>

<div id="flash"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.socket.io/4.7.5/socket.io.min.js"></script>
<script>
const API = '/api/v1';
let token       = localStorage.getItem('ovol_token');
let currentUser = null;
let catalogPage = 1;

// ── cart: { [productId]: { id, sku, name, price, quantity } }
let cart = JSON.parse(localStorage.getItem('ovol_cart') || '{}');

// ── Helpers ────────────────────────────────────────────────
function api(method, url, data) {
    return $.ajax({
        method, url: API + url,
        data: data ? JSON.stringify(data) : undefined,
        contentType: 'application/json',
        headers: token ? { Authorization: 'Bearer ' + token } : {},
    });
}

function fmt(val) { return '€ ' + parseFloat(val || 0).toFixed(2); }

function badgeHtml(status, label) {
    return `<span class="badge badge-${status}">${label || status}</span>`;
}

function flash(msg, isError = false) {
    $('#flash').removeClass('error').toggleClass('error', isError).text(msg).fadeIn(200);
    setTimeout(() => $('#flash').fadeOut(400), 3500);
}

function saveCart() {
    localStorage.setItem('ovol_cart', JSON.stringify(cart));
    updateCartBadge();
}

function updateCartBadge() {
    const count = Object.keys(cart).length;
    if (count > 0) {
        $('#cart-badge').text(count).show();
    } else {
        $('#cart-badge').hide();
    }
}

// ── Tabs ────────────────────────────────────────────────────
$(document).on('click', '.tab-btn', function () {
    const tab = $(this).data('tab');
    if (tab === 'catalog') {
        const catId = $(this).data('category');
        if (catId !== undefined) {
            // If data-category is explicitly set (including '' for "all"), apply it
            $('#f-category').val(catId ?? '');
        }
    }
    $('.tab-btn').removeClass('active');
    $(this).addClass('active');
    switchTab(tab);
});

function switchTab(tab) {
    $('.tab-content').removeClass('active');
    $(`#tab-${tab}`).addClass('active');

    if (tab === 'catalog') loadCatalog(1);
    if (tab === 'cart')    renderCart();
    if (tab === 'orders')  loadOrders();
}

$('#go-catalog').on('click', function (e) {
    e.preventDefault();
    switchTab('catalog');
});

// ── Auth ────────────────────────────────────────────────────
function showLogin() {
    $('#login-section').show();
    $('#app').hide();
    $('#logout-btn').hide();
    $('#user-name').text('');
}

function showApp(user) {
    currentUser = user;
    $('#login-section').hide();
    $('#app').show();
    $('#logout-btn').show();
    $('#user-name').text(user.name);
    updateCartBadge();
    renderAccount(user);
    loadCategories();
    connectSocket(user.id);
}

$('#login-btn').on('click', function () {
    const email    = $('#email').val().trim();
    const password = $('#password').val().trim();
    if (!email || !password) return;

    $(this).prop('disabled', true).text('A entrar...');
    $('#login-error').hide();

    $.ajax({
        method: 'POST', url: API + '/auth/login',
        contentType: 'application/json',
        data: JSON.stringify({ email, password }),
    }).done(function (res) {
        token = res.token;
        localStorage.setItem('ovol_token', token);
        showApp(res.user);
    }).fail(function (xhr) {
        $('#login-error').text(xhr.responseJSON?.message || 'Credenciais inválidas.').show();
    }).always(() => $('#login-btn').prop('disabled', false).text('Entrar'));
});

$('#password').on('keypress', e => { if (e.which === 13) $('#login-btn').trigger('click'); });

$('#logout-btn').on('click', function () {
    api('POST', '/auth/logout').always(function () {
        token = null;
        localStorage.removeItem('ovol_token');
        showLogin();
    });
});

// ── My Account ───────────────────────────────────────────────
function renderAccount(user) {
    const roleMap = { admin: 'Admin Empresa', customer: 'Cliente' };
    $('#acc-name').text(user.name);
    $('#acc-email').text(user.email);
    $('#acc-role').text(roleMap[user.role] || user.role);

    const company = user.company;
    if (company) {
        $('#acc-company-name').text(company.name || '—');
        $('#acc-company-group').text(company.group || '—');
        const credit = company.credit;
        if (credit) {
            $('#acc-payment-days').text(credit.payment_days + ' dias');
            $('#acc-credit-limit').text(fmt(credit.credit_limit));
            $('#acc-balance').text(fmt(credit.balance));
            $('#acc-available').text(fmt(credit.available));
            const limit = parseFloat(credit.credit_limit) || 0;
            const used  = parseFloat(credit.balance) || 0;
            const pct   = limit > 0 ? Math.min((used / limit) * 100, 100) : 0;
            $('#acc-usage-pct').text(pct.toFixed(1) + '%');
            $('#acc-credit-bar')
                .css('width', pct + '%')
                .removeClass('warn danger')
                .toggleClass('warn',   pct >= 70 && pct < 90)
                .toggleClass('danger', pct >= 90);
        }
    } else {
        $('#acc-company-name, #acc-company-group, #acc-payment-days').text('—');
    }
}

// ── Catalog ──────────────────────────────────────────────────
function loadCategories() {
    const $nav = $('#category-tabs').empty();

    function injectNav(cats) {
        // "Todos" always first
        $nav.append($('<button>', { class: 'tab-btn', 'data-tab': 'catalog', 'data-category': '', text: 'Todos' }));

        cats.filter(c => !c.parent_id).forEach(c => {
            $nav.append($('<button>', { class: 'tab-btn', 'data-tab': 'catalog', 'data-category': c.id, text: c.name }));
        });

        // Activate first button
        $nav.find('.tab-btn').first().addClass('active');
    }

    api('GET', '/categories').done(function (res) {
        const cats = Array.isArray(res) ? res : (res.data || []);

        // Populate the filter dropdown (all categories)
        cats.forEach(c => $('#f-category').append(`<option value="${c.id}">${c.name}</option>`));

        injectNav(cats);
    }).fail(() => injectNav([]));
}

function loadCatalog(page) {
    catalogPage = page;
    const params = { page, per_page: 12 };
    const search   = $('#f-name').val().trim();
    const cat    = $('#f-category').val();
    const stock  = $('#f-stock').val();
    if (search)  params.search = search;
    if (cat)   params.category_id = cat;
    if (stock) params.in_stock = stock;

    $('#products-grid').html('<div class="catalog-loading">A carregar produtos...</div>');
    $('#catalog-pagination').empty();

    api('GET', '/products?' + $.param(params)).done(function (res) {
        renderProducts(res.data || []);
        renderCatalogPagination(res.meta);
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
        const inStock  = p.is_in_stock;
        const stockBadge = inStock
            ? `<span class="badge badge-stock-in">Em stock (${p.qty})</span>`
            : `<span class="badge badge-stock-out">Sem stock</span>`;

        const inCartQty = cart[p.id]?.quantity || '';
        const $card = $(`
            <div class="product-card" data-id="${p.id}">
                <div>
                    <div class="p-name">${p.name}</div>
                    <div class="p-sku">${p.sku}</div>
                </div>
                ${stockBadge}
                <div class="p-price">${fmt(p.price)}</div>
                <div class="p-add">
                    <input type="number" class="qty-input" min="1" value="${inCartQty || 1}" placeholder="1">
                    <button class="add-to-cart-btn" ${!inStock ? 'disabled' : ''} data-id="${p.id}" data-name="${p.name}" data-sku="${p.sku}" data-price="${p.price}">
                        ${inStock ? (cart[p.id] ? 'Atualizar' : '+ Carrinho') : 'Esgotado'}
                    </button>
                </div>
            </div>
        `);

        grid.append($card);
    });

    // Bind add-to-cart
    grid.find('.add-to-cart-btn').on('click', function () {
        const $btn  = $(this);
        const id    = parseInt($btn.data('id'));
        const qty   = parseInt($btn.closest('.product-card').find('.qty-input').val()) || 1;
        const name  = $btn.data('name');
        const sku   = $btn.data('sku');
        const price = parseFloat($btn.data('price'));

        cart[id] = { id, sku, name, price, quantity: qty };
        saveCart();

        $btn.text('✓ Adicionado');
        setTimeout(() => $btn.text(cart[id] ? 'Atualizar' : '+ Carrinho'), 1200);
        flash(`"${name}" adicionado ao carrinho.`);
    });
}

function renderCatalogPagination(meta) {
    const pg = $('#catalog-pagination').empty();
    if (!meta || meta.last_page <= 1) return;

    for (let p = 1; p <= meta.last_page; p++) {
        const style = p === catalogPage ? 'background:#4f8ef7;color:#fff;' : 'background:#fff;color:#333;';
        const btn = $(`<button style="border:1px solid #ddd;padding:5px 12px;border-radius:4px;cursor:pointer;font-size:0.83rem;${style}">${p}</button>`);
        btn.on('click', () => loadCatalog(p));
        pg.append(btn);
    }
}

$('#f-apply').on('click', () => loadCatalog(1));
$('#f-name').on('keypress', e => { if (e.which === 13) loadCatalog(1); });

let searchDebounce;
$('#f-name').on('input', () => {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => loadCatalog(1), 400);
});

// ── Cart ─────────────────────────────────────────────────────
function renderCart() {
    const ids = Object.keys(cart);

    if (!ids.length) {
        $('#cart-empty').show();
        $('#cart-content').hide();
        return;
    }

    $('#cart-empty').hide();
    $('#cart-content').show();

    const tbody = $('#cart-body').empty();
    let total = 0;

    ids.forEach(id => {
        const item     = cart[id];
        const subtotal = item.price * item.quantity;
        total += subtotal;

        const $row = $(`
            <tr data-id="${item.id}">
                <td><strong>${item.name}</strong><br><span style="color:#aaa;font-size:0.78rem">${item.sku}</span></td>
                <td>${fmt(item.price)}</td>
                <td><input type="number" class="cart-qty" min="1" value="${item.quantity}" data-id="${item.id}"></td>
                <td class="row-subtotal">${fmt(subtotal)}</td>
                <td><button class="cart-remove" data-id="${item.id}">Remover</button></td>
            </tr>
        `);
        tbody.append($row);
    });

    $('#cart-total').text(fmt(total));

    // Qty change
    tbody.find('.cart-qty').on('change', function () {
        const id  = parseInt($(this).data('id'));
        const qty = parseInt($(this).val()) || 1;
        if (qty < 1) { $(this).val(1); return; }
        cart[id].quantity = qty;
        const sub = cart[id].price * qty;
        $(this).closest('tr').find('.row-subtotal').text(fmt(sub));
        recalcTotal();
        saveCart();
    });

    // Remove
    tbody.find('.cart-remove').on('click', function () {
        const id = parseInt($(this).data('id'));
        delete cart[id];
        saveCart();
        renderCart();
    });
}

function recalcTotal() {
    let total = 0;
    Object.values(cart).forEach(item => { total += item.price * item.quantity; });
    $('#cart-total').text(fmt(total));
}

$('#order-btn').on('click', function () {
    const items = Object.values(cart).map(item => ({
        product_id: item.id,
        quantity:   item.quantity,
    }));

    if (!items.length) return;

    $(this).prop('disabled', true).text('A criar...');

    const payload = { items, notes: $('#cart-notes').val().trim() || null };

    api('POST', '/orders', payload).done(function (res) {
        const order = res.data ?? res;
        cart = {};
        saveCart();
        renderCart();
        flash(`Encomenda #${order.id} criada! Vá a Encomendas para submeter.`);
        switchTab('orders');
    }).fail(function (xhr) {
        flash(xhr.responseJSON?.message || 'Erro ao criar encomenda.', true);
    }).always(() => $('#order-btn').prop('disabled', false).text('Criar Encomenda'));
});

// ── Orders ───────────────────────────────────────────────────
function loadOrders() {
    $('#orders-loading').show();
    $('#orders-table, #orders-empty').hide();

    api('GET', '/orders').done(function (res) {
        const orders = res.data || [];
        const tbody  = $('#orders-body').empty();

        if (!orders.length) {
            $('#orders-empty').show();
        } else {
            orders.forEach(o => {
                tbody.append(`
                    <tr data-id="${o.id}">
                        <td><strong>#${o.id}</strong></td>
                        <td>${badgeHtml(o.status, o.status_label)}</td>
                        <td>${fmt(o.total)}</td>
                        <td>${o.created_at}</td>
                    </tr>
                `);
            });
            $('#orders-table').show();
        }
    }).fail(() => flash('Erro ao carregar encomendas.', true))
      .always(() => $('#orders-loading').hide());
}

// ── Order detail overlay ─────────────────────────────────────
$(document).on('click', '#orders-body tr[data-id]', function () {
    openOrderDetail($(this).data('id'));
});

function openOrderDetail(id) {
    api('GET', `/orders/${id}`).done(function (res) {
        const o = res.data ?? res;

        $('#detail-title').text(`Encomenda #${o.id}`);
        $('#d-status').html(badgeHtml(o.status, o.status_label));
        $('#d-total').text(fmt(o.total));
        $('#d-date').text(o.created_at);

        if (o.notes) {
            $('#d-notes-wrap').text(o.notes).show();
        } else {
            $('#d-notes-wrap').hide();
        }

        // Submit button: only for draft orders
        if (o.status === 'draft') {
            $('#d-submit-btn').off('click').on('click', function () {
                submitOrder(o.id, $(this));
            });
            $('#d-submit-wrap').show();
        } else {
            $('#d-submit-wrap').hide();
        }

        // Items
        const items = $('#d-items').empty();
        (o.items || []).forEach(item => {
            items.append(`
                <tr>
                    <td>${item.sku}</td><td>${item.name}</td>
                    <td>${item.quantity}</td><td>${fmt(item.price)}</td><td>${fmt(item.row_total)}</td>
                </tr>
            `);
        });

        // History
        const hist = $('#d-history').empty();
        (o.status_history || []).forEach(h => {
            hist.append(`<li><span>${badgeHtml(h.status, h.status_label)}</span><span style="color:#aaa;font-size:0.8rem">${h.created_at}</span></li>`);
        });

        $('#detail-overlay').css('display', 'flex');
    }).fail(() => flash('Erro ao carregar encomenda.', true));
}

$('#detail-close, #detail-overlay').on('click', function (e) {
    if (e.target === this) $('#detail-overlay').hide();
});

function submitOrder(orderId, $btn) {
    if (!confirm('Submeter esta encomenda? O stock será reservado.')) return;
    $btn.prop('disabled', true).text('A submeter...');

    api('POST', `/orders/${orderId}/submit`).done(function () {
        flash('Encomenda submetida com sucesso!');
        $('#detail-overlay').hide();
        loadOrders();
    }).fail(function (xhr) {
        flash(xhr.responseJSON?.message || 'Erro ao submeter.', true);
        $btn.prop('disabled', false).text('Submeter Encomenda');
    });
}

// ── Socket.io ─────────────────────────────────────────────────
function connectSocket(customerId) {
    try {
        const socket = io('http://localhost:3000', { auth: { customer_id: customerId } });
        socket.on('order.status.updated', function (data) {
            const row = $(`#orders-body tr[data-id="${data.order_id}"]`);
            if (row.length) {
                row.find('td:nth-child(2)').html(badgeHtml(data.status, data.status_label));
                row.addClass('row-updated');
                setTimeout(() => row.removeClass('row-updated'), 2100);
            }
            flash(`Encomenda #${data.order_id} → ${data.status_label}`);
        });
    } catch (e) { /* socket server may not be running in dev */ }
}

// ── Init ─────────────────────────────────────────────────────
if (token) {
    api('GET', '/me').done(function (res) {
        showApp(res);
    }).fail(function () {
        token = null;
        localStorage.removeItem('ovol_token');
        showLogin();
    });
} else {
    showLogin();
}
</script>
</body>
</html>
