<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVOL — @yield('title', 'Backoffice')</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; color: #333; min-height: 100vh; }

        /* ── Header ─────────────────────────────────────────────── */
        header {
            background: #1a1a2e; color: #fff;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 32px; height: 56px; position: sticky; top: 0; z-index: 100;
            box-shadow: 0 2px 8px rgba(0,0,0,.3);
        }
        .header-brand { font-size: 1rem; font-weight: bold; letter-spacing: 1px; flex-shrink: 0; text-decoration: none; color: #fff; }
        nav { display: flex; gap: 2px; margin-left: 32px; }
        .nav-link {
            color: rgba(255,255,255,.6); text-decoration: none;
            padding: 0 16px; height: 56px; display: flex; align-items: center;
            font-size: 0.88rem; border-bottom: 3px solid transparent;
            transition: color 0.15s;
        }
        .nav-link:hover { color: rgba(255,255,255,.9); }
        .nav-link.active { color: #fff; border-bottom-color: #4f8ef7; }
        .header-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
        #admin-name { font-size: 0.83rem; opacity: 0.65; }
        #logout-btn { background: #e74c3c; color: #fff; border: none; padding: 6px 14px; border-radius: 4px; cursor: pointer; font-size: 0.82rem; }

        /* ── Layout ──────────────────────────────────────────────── */
        .container { max-width: 1200px; margin: 0 auto; padding: 28px 20px; }

        /* ── Forms ───────────────────────────────────────────────── */
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.83rem; font-weight: bold; color: #555; }
        .form-group input, .form-group select { width: 100%; padding: 9px 11px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.88rem; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4f8ef7; }
        .form-row { display: flex; gap: 12px; }
        .form-row .form-group { flex: 1; }

        /* ── Buttons ─────────────────────────────────────────────── */
        .btn-primary  { background: #1a1a2e; color: #fff; border: none; padding: 9px 18px; border-radius: 4px; cursor: pointer; font-size: 0.88rem; text-decoration: none; display: inline-block; }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-sm       { background: #1a1a2e; color: #fff; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; text-decoration: none; display: inline-block; }
        .btn-danger   { background: #e74c3c; color: #fff; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; }
        .btn-secondary { background: #95a5a6; color: #fff; border: none; padding: 9px 16px; border-radius: 4px; cursor: pointer; font-size: 0.88rem; text-decoration: none; display: inline-block; }

        /* ── Tables ──────────────────────────────────────────────── */
        .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
        .data-table thead { background: #1a1a2e; color: #fff; }
        .data-table th, .data-table td { padding: 10px 14px; text-align: left; font-size: 0.85rem; }
        .data-table tbody tr { border-bottom: 1px solid #f0f0f0; }
        .data-table tbody tr:hover { background: #f9f9f9; }
        .data-table tbody tr:last-child { border-bottom: none; }
        .cell-actions { display: flex; gap: 6px; align-items: center; }

        /* ── Badges ──────────────────────────────────────────────── */
        .badge { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 0.74rem; font-weight: bold; text-transform: uppercase; }
        .badge-draft     { background: #ecf0f1; color: #7f8c8d; }
        .badge-submitted { background: #fef9e7; color: #f39c12; }
        .badge-approved  { background: #eaf6ff; color: #2980b9; }
        .badge-preparing { background: #f0eaff; color: #8e44ad; }
        .badge-shipped   { background: #eafaf1; color: #27ae60; }
        .badge-cancelled { background: #fdedec; color: #e74c3c; }
        .badge-default   { background: #eef; color: #336; }

        /* ── Page head ───────────────────────────────────────────── */
        .page-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
        .page-head h2 { font-size: 1.1rem; font-weight: bold; }

        /* ── Flash ───────────────────────────────────────────────── */
        #flash { position: fixed; bottom: 24px; right: 24px; z-index: 300; background: #2ecc71; color: #fff; padding: 12px 20px; border-radius: 6px; font-size: 0.87rem; display: none; box-shadow: 0 2px 8px rgba(0,0,0,.2); }
        #flash.error { background: #e74c3c; }

        .empty-cell   { text-align: center; color: #aaa; padding: 28px; font-style: italic; }
        .loading-cell { text-align: center; color: #bbb; padding: 28px; }
    </style>
    @yield('styles')
</head>
<body>

<header>
    <a class="header-brand" href="{{ url('/admin') }}">OVOL Backoffice</a>
    <nav>
        <a class="nav-link @yield('nav_dashboard')"   href="{{ url('/admin') }}">Dashboard</a>
        <a class="nav-link @yield('nav_companies')"  href="{{ url('/admin/companies') }}">Empresas</a>
        <a class="nav-link @yield('nav_customers')"  href="{{ url('/admin/customers') }}">Clientes</a>
        <a class="nav-link @yield('nav_orders')"     href="{{ url('/admin/orders') }}">Encomendas</a>
        <a class="nav-link @yield('nav_products')"   href="{{ url('/admin/catalog/products') }}">Produtos</a>
        <a class="nav-link @yield('nav_categories')" href="{{ url('/admin/catalog/categories') }}">Categorias</a>
        <a class="nav-link @yield('nav_groups')"     href="{{ url('/admin/customer-groups') }}">Grupos</a>
    </nav>
    <div class="header-right">
        <span id="admin-name"></span>
        <button id="logout-btn">Sair</button>
    </div>
</header>

@yield('content')

<div id="flash"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
const API = '/api/v1/admin';
let adminToken = localStorage.getItem('ovol_admin_token');

window.apiFetch = function(method, url, data) {
    return $.ajax({
        method, url: API + url,
        data: data ? JSON.stringify(data) : undefined,
        contentType: 'application/json',
        headers: adminToken ? { Authorization: 'Bearer ' + adminToken } : {},
    });
};

window.flash = function(msg, isError = false) {
    $('#flash').removeClass('error').toggleClass('error', isError).text(msg).fadeIn(200);
    setTimeout(() => $('#flash').fadeOut(400), 3500);
};

window.fmt   = val => '€ ' + parseFloat(val || 0).toFixed(2);
window.badge = (status, label) => `<span class="badge badge-${status || 'default'}">${label || status || '—'}</span>`;

// ── Auth guard ────────────────────────────────────────────────
(function init() {
    if (!adminToken) {
        window.location.href = '{{ url("/admin/login") }}';
        return;
    }
    apiFetch('GET', '/me').done(function (res) {
        $('#admin-name').text(res.name);
        if (typeof pageInit === 'function') pageInit();
    }).fail(function () {
        localStorage.removeItem('ovol_admin_token');
        window.location.href = '{{ url("/admin/login") }}';
    });
})();

$('#logout-btn').on('click', function () {
    apiFetch('POST', '/auth/logout').always(function () {
        localStorage.removeItem('ovol_admin_token');
        window.location.href = '{{ url("/admin/login") }}';
    });
});
</script>

@yield('scripts')

</body>
</html>
