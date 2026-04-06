<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVOL — @yield('title', 'Portal Cliente')</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; color: #333; min-height: 100vh; }

        /* ── Header ─────────────────────────────────────────── */
        header {
            background: #1a1a2e; color: #fff;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 32px; height: 60px; position: sticky; top: 0; z-index: 200;
            box-shadow: 0 2px 8px rgba(0,0,0,.3);
        }
        .header-brand { font-size: 1.05rem; font-weight: bold; letter-spacing: 1px; color: #fff; text-decoration: none; }
        nav { display: flex; gap: 4px; margin-left: 28px; }
        .nav-link {
            color: rgba(255,255,255,.6); text-decoration: none;
            padding: 0 14px; height: 60px; display: flex; align-items: center;
            font-size: 0.87rem; border-bottom: 3px solid transparent; transition: color 0.15s;
        }
        .nav-link:hover { color: rgba(255,255,255,.9); }
        .nav-link.active { color: #fff; border-bottom-color: #4f8ef7; }
        /* ── Header search ───────────────────────────────────── */
        .header-search { display: flex; align-items: center; flex: 1; max-width: 340px; margin: 0 24px; }
        .header-search input {
            width: 100%; padding: 7px 12px; border-radius: 4px 0 0 4px;
            border: none; background: rgba(255,255,255,.1); color: #fff;
            font-size: 0.85rem; outline: none;
        }
        .header-search input::placeholder { color: rgba(255,255,255,.4); }
        .header-search input:focus { background: rgba(255,255,255,.18); }
        .header-search button {
            padding: 7px 12px; border: none; background: rgba(255,255,255,.15);
            color: rgba(255,255,255,.7); border-radius: 0 4px 4px 0; cursor: pointer; font-size: 0.9rem;
        }
        .header-search button:hover { background: rgba(255,255,255,.25); color: #fff; }

        .header-right { display: flex; align-items: center; gap: 16px; }
        #user-name { font-size: 0.82rem; opacity: 0.65; color: #fff; text-decoration: none; cursor: pointer; }
        #user-name:hover { opacity: 1; text-decoration: underline; }
        #logout-btn { background: none; border: 1px solid rgba(255,255,255,.3); color: rgba(255,255,255,.7); padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; }
        #logout-btn:hover { border-color: #fff; color: #fff; }

        /* ── Cart icon ───────────────────────────────────────── */
        .cart-icon-btn {
            position: relative; background: none; border: none; cursor: pointer;
            color: rgba(255,255,255,.7); padding: 6px 8px; line-height: 1;
            font-size: 1.2rem; display: flex; align-items: center;
        }
        .cart-icon-btn:hover { color: #fff; }
        .cart-count {
            position: absolute; top: 0; right: 0; background: #e74c3c; color: #fff;
            border-radius: 50%; width: 17px; height: 17px; font-size: 0.65rem; font-weight: bold;
            display: flex; align-items: center; justify-content: center; display: none;
        }

        /* ── Mini-cart dropdown ──────────────────────────────── */
        .minicart-wrap { position: relative; }
        .minicart {
            display: none; position: absolute; top: calc(100% + 12px); right: 0;
            background: #fff; border-radius: 8px; width: 340px;
            box-shadow: 0 8px 32px rgba(0,0,0,.18); z-index: 300;
            overflow: hidden;
        }
        .minicart-header { padding: 14px 18px; border-bottom: 1px solid #f0f0f0; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #999; }
        .minicart-items { max-height: 300px; overflow-y: auto; }
        .minicart-empty { padding: 28px 18px; text-align: center; color: #aaa; font-size: 0.87rem; font-style: italic; }
        .minicart-item { display: flex; align-items: center; gap: 12px; padding: 12px 18px; border-bottom: 1px solid #f8f8f8; }
        .minicart-item-info { flex: 1; min-width: 0; }
        .minicart-item-name { font-size: 0.86rem; font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .minicart-item-sub  { font-size: 0.78rem; color: #888; margin-top: 2px; }
        .minicart-item-price { font-size: 0.9rem; font-weight: bold; color: #1a1a2e; white-space: nowrap; }
        .minicart-remove { background: none; border: none; color: #ccc; cursor: pointer; font-size: 1rem; line-height: 1; flex-shrink: 0; }
        .minicart-remove:hover { color: #e74c3c; }
        .minicart-footer { padding: 14px 18px; border-top: 1px solid #f0f0f0; }
        .minicart-total { display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 12px; }
        .minicart-total .label { color: #888; }
        .minicart-total .value { font-weight: bold; font-size: 1rem; color: #1a1a2e; }
        .minicart-checkout { display: block; width: 100%; background: #1a1a2e; color: #fff; border: none; padding: 10px; border-radius: 4px; cursor: pointer; font-size: 0.9rem; font-weight: bold; text-align: center; text-decoration: none; }
        .minicart-checkout:hover { background: #2c2c4e; }

        /* ── Container ───────────────────────────────────────── */
        .container { max-width: 1200px; margin: 0 auto; padding: 28px 20px; }
        .page-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .page-head h1 { font-size: 1.2rem; font-weight: bold; }

        /* ── Forms ───────────────────────────────────────────── */
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.83rem; font-weight: bold; color: #555; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 9px 11px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.88rem;
        }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4f8ef7; }
        .form-row { display: flex; gap: 12px; }
        .form-row .form-group { flex: 1; }

        /* ── Buttons ─────────────────────────────────────────── */
        .btn-primary  { background: #1a1a2e; color: #fff; border: none; padding: 9px 18px; border-radius: 4px; cursor: pointer; font-size: 0.88rem; text-decoration: none; display: inline-block; }
        .btn-primary:hover { background: #2c2c4e; }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-secondary { background: #95a5a6; color: #fff; border: none; padding: 9px 16px; border-radius: 4px; cursor: pointer; font-size: 0.88rem; text-decoration: none; display: inline-block; }
        .btn-success  { background: #27ae60; color: #fff; border: none; padding: 9px 18px; border-radius: 4px; cursor: pointer; font-size: 0.88rem; }
        .btn-success:hover { background: #219a52; }
        .btn-success:disabled { opacity: 0.5; cursor: not-allowed; }

        /* ── Badges ──────────────────────────────────────────── */
        .badge { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 0.74rem; font-weight: bold; text-transform: uppercase; }
        .badge-draft     { background: #ecf0f1; color: #7f8c8d; }
        .badge-submitted { background: #fef9e7; color: #f39c12; }
        .badge-approved  { background: #eaf6ff; color: #2980b9; }
        .badge-preparing { background: #f0eaff; color: #8e44ad; }
        .badge-shipped   { background: #eafaf1; color: #27ae60; }
        .badge-cancelled { background: #fdedec; color: #e74c3c; }

        /* ── Flash ───────────────────────────────────────────── */
        #flash { position: fixed; bottom: 24px; right: 24px; z-index: 400; background: #2ecc71; color: #fff; padding: 12px 20px; border-radius: 6px; font-size: 0.87rem; display: none; box-shadow: 0 2px 8px rgba(0,0,0,.2); }
        #flash.error { background: #e74c3c; }

        /* ── Tables ──────────────────────────────────────────── */
        .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
        .data-table thead { background: #1a1a2e; color: #fff; }
        .data-table th, .data-table td { padding: 11px 14px; text-align: left; font-size: 0.86rem; }
        .data-table tbody tr { border-bottom: 1px solid #f0f0f0; }
        .data-table tbody tr:last-child { border-bottom: none; }
        .data-table tbody tr.clickable:hover { background: #f9f9f9; cursor: pointer; }
        .empty-cell   { text-align: center; color: #aaa; padding: 32px; font-style: italic; }
        .loading-cell { text-align: center; color: #bbb; padding: 32px; }

    </style>

    @yield('styles')
</head>
<body>

<header>
    <div style="display:flex;align-items:center">
        <a class="header-brand" href="{{ url('/loja') }}">OVOL</a>
        <nav id="category-nav">
            {{-- Categories are injected here by JS after login --}}
        </nav>
    </div>

    <form class="header-search" id="header-search-form" onsubmit="return false">
        <input type="text" id="header-search" placeholder="Pesquisar produtos..." autocomplete="off">
        <button type="submit" title="Pesquisar">&#128269;</button>
    </form>

    <div class="header-right">
        <a id="user-name" href="{{ url('/loja/conta') }}" title="A Minha Conta"></a>

        {{-- Cart icon + mini-cart --}}
        <div class="minicart-wrap" id="minicart-wrap">
            <button class="cart-icon-btn" id="cart-icon-btn" title="Carrinho">
                &#128722;
                <span class="cart-count" id="cart-count">0</span>
            </button>
            <div class="minicart" id="minicart">
                <div class="minicart-header">Carrinho</div>
                <div class="minicart-items" id="minicart-items">
                    <div class="minicart-empty">O carrinho está vazio.</div>
                </div>
                <div class="minicart-footer" id="minicart-footer" style="display:none">
                    <div class="minicart-total">
                        <span class="label">Total</span>
                        <span class="value" id="minicart-total">€ 0,00</span>
                    </div>
                    <a href="{{ url('/loja/carrinho') }}" class="minicart-checkout">Ver Carrinho & Encomendar</a>
                </div>
            </div>
        </div>

        <button id="logout-btn" style="display:none">Sair</button>
    </div>
</header>

@yield('content')

<div id="flash"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="http://localhost:3000/socket.io/socket.io.js"></script>
<script>
const API = '/api/v1';
let customerToken = localStorage.getItem('ovol_token');

// ── API helper ────────────────────────────────────────────────
window.apiFetch = function (method, url, data) {
    return $.ajax({
        method, url: API + url,
        data: data ? JSON.stringify(data) : undefined,
        contentType: 'application/json',
        headers: customerToken ? { Authorization: 'Bearer ' + customerToken } : {},
    });
};

window.flash = function (msg, isError = false) {
    $('#flash').removeClass('error').toggleClass('error', isError).text(msg).fadeIn(200);
    setTimeout(() => $('#flash').fadeOut(400), 3500);
};

window.fmt  = val => '€ ' + parseFloat(val || 0).toFixed(2);
window.badge = (status, label) => `<span class="badge badge-${status || 'default'}">${label || status || '—'}</span>`;

// ── Cart (localStorage) ───────────────────────────────────────
window.cart = JSON.parse(localStorage.getItem('ovol_cart') || '{}');

window.saveCart = function () {
    localStorage.setItem('ovol_cart', JSON.stringify(window.cart));
    updateCartUI();
};

window.addToCart = function (product, qty) {
    qty = parseInt(qty) || 1;
    if (window.cart[product.id]) {
        window.cart[product.id].quantity += qty;
    } else {
        window.cart[product.id] = { ...product, quantity: qty };
    }
    window.saveCart();
};

function updateCartUI() {
    const items = Object.values(window.cart);
    const count = items.length;

    // Badge
    if (count > 0) {
        $('#cart-count').text(count).show();
    } else {
        $('#cart-count').hide();
    }

    // Mini-cart items
    const $items = $('#minicart-items').empty();
    if (!count) {
        $items.append('<div class="minicart-empty">O carrinho está vazio.</div>');
        $('#minicart-footer').hide();
        return;
    }

    let total = 0;
    items.forEach(item => {
        const sub = item.price * item.quantity;
        total += sub;
        $items.append(`
            <div class="minicart-item">
                <div class="minicart-item-info">
                    <div class="minicart-item-name">${item.name}</div>
                    <div class="minicart-item-sub">${item.quantity} × ${fmt(item.price)}</div>
                </div>
                <div class="minicart-item-price">${fmt(sub)}</div>
                <button class="minicart-remove" data-id="${item.id}" title="Remover">×</button>
            </div>
        `);
    });

    $('#minicart-total').text(fmt(total));
    $('#minicart-footer').show();

    $items.find('.minicart-remove').on('click', function (e) {
        e.stopPropagation();
        delete window.cart[$(this).data('id')];
        window.saveCart();
    });
}

// ── Mini-cart toggle ──────────────────────────────────────────
$('#cart-icon-btn').on('click', function (e) {
    e.stopPropagation();
    $('#minicart').toggle();
});

$(document).on('click', function (e) {
    if (!$(e.target).closest('#minicart-wrap').length) {
        $('#minicart').hide();
    }
});

// ── Socket.io ─────────────────────────────────────────────────
window.socket = null;

function connectSocket(customerId) {
    window.socket = io('http://localhost:3000', { transports: ['websocket'] });

    window.socket.on('connect', function () {
        window.socket.emit('subscribe', customerId);
    });

    window.socket.on('order.status.updated', function (data) {
        flash('Encomenda #' + data.order_id + ' → ' + (data.status_label || data.status));
        if (typeof onOrderStatusUpdated === 'function') onOrderStatusUpdated(data);
    });
}

// ── Category nav ─────────────────────────────────────────────
function loadCategoryNav() {
    apiFetch('GET', '/categories').done(function (res) {
        const allCats = Array.isArray(res) ? res : (res.data || []);
        const roots   = allCats.filter(c => c.parent_id === null || c.parent_id === undefined);
        const $nav    = $('#category-nav');
        $nav.empty();

        const currentCat = new URLSearchParams(window.location.search).get('category_id');
        roots.forEach(function (c) {
            const isActive = String(currentCat) === String(c.id);
            $nav.append(`<a class="nav-link ${isActive ? 'active' : ''}" href="{{ url('/loja') }}?category_id=${c.id}">${c.name}</a>`);
        });
    });
}

// ── Auth guard ────────────────────────────────────────────────
(function init() {
    if (!customerToken) {
        window.location.href = '{{ url("/loja/login") }}';
        return;
    }
    apiFetch('GET', '/me').done(function (res) {
        const user = res.data ?? res;
        $('#user-name').text(user.name);
        $('#logout-btn').show();
        updateCartUI();
        connectSocket(user.id);
        loadCategoryNav();
        if (typeof pageInit === 'function') pageInit();
    }).fail(function () {
        localStorage.removeItem('ovol_token');
        window.location.href = '{{ url("/loja/login") }}';
    });
})();

// ── Header search ────────────────────────────────────────────
$('#header-search-form').on('submit', function () {
    const q = $('#header-search').val().trim();
    if (window.location.pathname === '{{ url("/loja") }}' || window.location.pathname === '/loja') {
        // On catalog page — delegate to page's search handler
        if (typeof window.catalogSearch === 'function') window.catalogSearch(q);
    } else {
        // Other pages — redirect to catalog with search term
        window.location.href = '{{ url("/loja") }}' + (q ? '?q=' + encodeURIComponent(q) : '');
    }
});

$('#logout-btn').on('click', function () {
    apiFetch('POST', '/auth/logout').always(function () {
        localStorage.removeItem('ovol_token');
        window.location.href = '{{ url("/loja/login") }}';
    });
});
</script>

@yield('scripts')

</body>
</html>
