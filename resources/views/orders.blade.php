<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVOL — Encomendas</title>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.3/themes/base/jquery-ui.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body { font-family: Arial, sans-serif; background: #f4f4f4; color: #333; }

        header {
            background: #1a1a2e; color: #fff; padding: 16px 32px;
            display: flex; justify-content: space-between; align-items: center;
        }
        header h1 { font-size: 1.2rem; letter-spacing: 1px; }
        header span { font-size: 0.9rem; opacity: 0.7; }

        #logout-btn {
            background: #e74c3c; color: #fff; border: none;
            padding: 6px 14px; border-radius: 4px; cursor: pointer; font-size: 0.85rem;
        }

        .container { max-width: 1100px; margin: 32px auto; padding: 0 16px; }

        /* Login */
        #login-section {
            max-width: 400px; margin: 80px auto; background: #fff;
            border-radius: 8px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,0.1);
        }
        #login-section h2 { margin-bottom: 24px; font-size: 1.3rem; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.9rem; font-weight: bold; }
        .form-group input {
            width: 100%; padding: 10px 12px; border: 1px solid #ddd;
            border-radius: 4px; font-size: 0.95rem;
        }
        #login-btn {
            width: 100%; padding: 10px; background: #1a1a2e; color: #fff;
            border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;
            margin-top: 8px;
        }
        #login-btn:disabled { opacity: 0.6; cursor: not-allowed; }
        #login-error { color: #e74c3c; font-size: 0.85rem; margin-top: 8px; display: none; }

        /* Orders list */
        #orders-section { display: none; }

        .section-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px;
        }
        .section-header h2 { font-size: 1.2rem; }

        #notification {
            background: #2ecc71; color: #fff; padding: 12px 18px;
            border-radius: 6px; margin-bottom: 16px; display: none;
            font-size: 0.9rem;
        }

        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,0.08); }
        thead { background: #1a1a2e; color: #fff; }
        th, td { padding: 12px 16px; text-align: left; font-size: 0.9rem; }
        tbody tr { border-bottom: 1px solid #f0f0f0; transition: background 0.15s; }
        tbody tr:hover { background: #f9f9f9; cursor: pointer; }
        tbody tr:last-child { border-bottom: none; }

        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 12px;
            font-size: 0.78rem; font-weight: bold; text-transform: uppercase;
        }
        .badge-draft      { background: #ecf0f1; color: #7f8c8d; }
        .badge-submitted  { background: #fef9e7; color: #f39c12; }
        .badge-approved   { background: #eaf6ff; color: #2980b9; }
        .badge-preparing  { background: #eaf6ff; color: #8e44ad; }
        .badge-shipped    { background: #eafaf1; color: #27ae60; }
        .badge-cancelled  { background: #fdedec; color: #e74c3c; }

        #loading { text-align: center; padding: 40px; color: #999; display: none; }

        /* Detail dialog */
        .detail-row { display: flex; gap: 32px; margin-bottom: 20px; }
        .detail-col { flex: 1; }
        .detail-col h4 { font-size: 0.8rem; text-transform: uppercase; color: #999; margin-bottom: 6px; }
        .detail-col p { font-size: 0.95rem; }

        .items-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items-table th { background: #1a1a2e; color: #fff; padding: 8px; font-size: 0.8rem; text-align: left; }
        .items-table td { padding: 8px; font-size: 0.85rem; border-bottom: 1px solid #f0f0f0; }

        .history-list { list-style: none; margin-top: 8px; }
        .history-list li {
            display: flex; justify-content: space-between;
            padding: 6px 0; border-bottom: 1px solid #f5f5f5;
            font-size: 0.85rem;
        }
        .history-list li:last-child { border-bottom: none; }

        .ui-dialog-titlebar { background: #1a1a2e !important; color: #fff !important; }
        .ui-dialog-titlebar-close { color: #fff !important; }

        /* Highlight updated row */
        @keyframes highlight {
            0%   { background: #fffde7; }
            100% { background: transparent; }
        }
        .row-updated { animation: highlight 2s ease-out; }
    </style>
</head>
<body>

<header>
    <h1>OVOL — Gestão de Encomendas</h1>
    <div>
        <span id="user-name"></span>
        <button id="logout-btn" style="display:none; margin-left: 16px;">Sair</button>
    </div>
</header>

<!-- Login -->
<div id="login-section">
    <h2>Entrar</h2>
    <div class="form-group">
        <label>Email</label>
        <input type="email" id="email" placeholder="email@empresa.pt">
    </div>
    <div class="form-group">
        <label>Password</label>
        <input type="password" id="password" placeholder="••••••••">
    </div>
    <button id="login-btn">Entrar</button>
    <p id="login-error"></p>
</div>

<!-- Orders list -->
<div class="container">
    <div id="orders-section">
        <div class="section-header">
            <h2>As minhas encomendas</h2>
        </div>
        <div id="notification"></div>
        <div id="loading">A carregar...</div>
        <table id="orders-table" style="display:none">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Estado</th>
                    <th>Total</th>
                    <th>Notas</th>
                    <th>Data</th>
                </tr>
            </thead>
            <tbody id="orders-body"></tbody>
        </table>
    </div>
</div>

<!-- Order detail dialog -->
<div id="order-dialog" title="Detalhe da Encomenda" style="display:none">
    <div class="detail-row">
        <div class="detail-col">
            <h4>Estado</h4>
            <p id="d-status"></p>
        </div>
        <div class="detail-col">
            <h4>Total</h4>
            <p id="d-total"></p>
        </div>
        <div class="detail-col">
            <h4>Notas</h4>
            <p id="d-notes"></p>
        </div>
    </div>

    <h4 style="margin-bottom:8px">Artigos</h4>
    <table class="items-table">
        <thead><tr><th>SKU</th><th>Produto</th><th>Qtd</th><th>Preço</th><th>Total linha</th></tr></thead>
        <tbody id="d-items"></tbody>
    </table>

    <h4 style="margin: 16px 0 4px">Histórico</h4>
    <ul class="history-list" id="d-history"></ul>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.3/jquery-ui.min.js"></script>
<script src="https://cdn.socket.io/4.7.5/socket.io.min.js"></script>
<script>
const API = '/api/v1';
let token = localStorage.getItem('ovol_token');

// ── Helpers ──────────────────────────────────────────────────────────────────

function api(method, url, data) {
    return $.ajax({
        method,
        url: API + url,
        data: data ? JSON.stringify(data) : undefined,
        contentType: 'application/json',
        headers: token ? { Authorization: 'Bearer ' + token } : {},
    });
}

function badgeHtml(status, label) {
    return `<span class="badge badge-${status}">${label || status}</span>`;
}

function notify(message) {
    $('#notification').text(message).fadeIn(300);
    setTimeout(() => $('#notification').fadeOut(400), 4000);
}

// ── Auth ─────────────────────────────────────────────────────────────────────

function showLogin() {
    $('#login-section').show();
    $('#orders-section').hide();
    $('#logout-btn').hide();
    $('#user-name').text('');
}

function showOrders(userName) {
    $('#login-section').hide();
    $('#orders-section').show();
    $('#logout-btn').show();
    $('#user-name').text(userName);
    loadOrders();
    connectSocket();
}

$('#login-btn').on('click', function () {
    const email    = $('#email').val().trim();
    const password = $('#password').val().trim();

    if (!email || !password) return;

    $(this).prop('disabled', true).text('A entrar...');
    $('#login-error').hide();

    $.ajax({
        method: 'POST',
        url: API + '/auth/login',
        contentType: 'application/json',
        data: JSON.stringify({ email, password }),
    }).done(function (res) {
        token = res.token;
        localStorage.setItem('ovol_token', token);
        showOrders(res.user.name);
    }).fail(function (xhr) {
        const msg = xhr.responseJSON?.message || 'Credenciais inválidas.';
        $('#login-error').text(msg).show();
    }).always(function () {
        $('#login-btn').prop('disabled', false).text('Entrar');
    });
});

$('#password').on('keypress', function (e) {
    if (e.which === 13) $('#login-btn').trigger('click');
});

$('#logout-btn').on('click', function () {
    api('POST', '/auth/logout').always(function () {
        token = null;
        localStorage.removeItem('ovol_token');
        showLogin();
    });
});

// ── Orders list ───────────────────────────────────────────────────────────────

function loadOrders() {
    $('#loading').show();
    $('#orders-table').hide();

    api('GET', '/orders').done(function (res) {
        renderOrders(res.data);
    }).fail(function () {
        notify('Erro ao carregar encomendas.');
    }).always(function () {
        $('#loading').hide();
    });
}

function renderOrders(orders) {
    const tbody = $('#orders-body').empty();

    if (!orders.length) {
        tbody.append('<tr><td colspan="5" style="text-align:center;color:#999;padding:32px">Sem encomendas.</td></tr>');
    } else {
        orders.forEach(function (o) {
            tbody.append(`
                <tr data-id="${o.id}">
                    <td><strong>#${o.id}</strong></td>
                    <td>${badgeHtml(o.status, o.status_label)}</td>
                    <td>€ ${o.total}</td>
                    <td>${o.notes || '—'}</td>
                    <td>${o.created_at}</td>
                </tr>
            `);
        });
    }

    $('#orders-table').show();
}

// ── Order detail dialog ───────────────────────────────────────────────────────

$('#order-dialog').dialog({
    autoOpen: false,
    width: 700,
    modal: true,
});

$(document).on('click', '#orders-body tr', function () {
    const id = $(this).data('id');

    api('GET', `/orders/${id}`).done(function (res) {
        const o = res.data;

        $('#d-status').html(badgeHtml(o.status, o.status_label));
        $('#d-total').text('€ ' + o.total);
        $('#d-notes').text(o.notes || '—');

        const items = $('#d-items').empty();
        o.items.forEach(function (item) {
            items.append(`
                <tr>
                    <td>${item.sku}</td>
                    <td>${item.name}</td>
                    <td>${item.quantity}</td>
                    <td>€ ${item.price}</td>
                    <td>€ ${item.row_total}</td>
                </tr>
            `);
        });

        const history = $('#d-history').empty();
        o.status_history.forEach(function (h) {
            history.append(`<li><span>${h.status_label || h.status}</span><span style="color:#999">${h.created_at}</span></li>`);
        });

        $('#order-dialog').data('order-id', o.id).dialog('option', 'title', `Encomenda #${o.id}`).dialog('open');
    }).fail(function () {
        notify('Erro ao carregar detalhe.');
    });
});

// ── Socket.io ─────────────────────────────────────────────────────────────────

function connectSocket() {
    const socket = io('http://localhost:3000');

    socket.on('connect', function () {
        console.log('Socket.io connected');
    });

    socket.on('order.status.updated', function (data) {

        // Update the row in the table if visible
        const row = $(`#orders-body tr[data-id="${data.order_id}"]`);
        if (row.length) {
            row.find('td:nth-child(2)').html(badgeHtml(data.status, data.status_label));
            row.addClass('row-updated');
            setTimeout(() => row.removeClass('row-updated'), 2100);
        }

        // Update the open dialog if it belongs to this order
        const dialog = $('#order-dialog');
        if (dialog.dialog('isOpen') && dialog.data('order-id') == data.order_id) {
            $('#d-status').html(badgeHtml(data.status, data.status_label));
        }

        notify(`Encomenda #${data.order_id} atualizada para: ${data.status_label}`);
    });

    socket.on('disconnect', function () {
        console.log('Socket.io disconnected');
    });
}

// ── Init ──────────────────────────────────────────────────────────────────────

if (token) {
    api('GET', '/me').done(function (res) {
        showOrders(res.name);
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
