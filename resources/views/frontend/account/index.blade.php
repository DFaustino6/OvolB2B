@extends('layouts.customer')

@section('title', 'A Minha Conta')
@section('nav_account', 'active')

@section('styles')
<style>
    /* ── Account layout ── */
    .account-wrap {
        display: grid;
        grid-template-columns: 220px 1fr;
        gap: 24px;
        align-items: start;
    }

    /* ── Sidebar ── */
    .account-sidebar {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 1px 6px rgba(0,0,0,.07);
        overflow: hidden;
        position: sticky;
        top: 80px;
    }
    .sidebar-user {
        background: #1a1a2e;
        color: #fff;
        padding: 20px 18px;
    }
    .sidebar-user .user-greeting { font-size: 0.74rem; opacity: 0.55; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.4px; }
    .sidebar-user .user-name { font-size: 0.95rem; font-weight: bold; }
    .sidebar-user .user-role { font-size: 0.77rem; opacity: 0.5; margin-top: 3px; }
    .sidebar-nav { padding: 8px 0; display: flex; flex-direction: column; gap: 0; margin-left: 0; }
    .sidebar-link {
        display: flex; align-items: center; gap: 10px;
        padding: 11px 18px; font-size: 0.87rem; color: #555;
        cursor: pointer; text-decoration: none;
        border-left: 3px solid transparent;
        transition: background 0.12s, color 0.12s;
    }
    .sidebar-link:hover { background: #f7f8fa; color: #1a1a2e; }
    .sidebar-link.active { background: #f0f4ff; color: #1a1a2e; font-weight: bold; border-left-color: #4f8ef7; }
    .sidebar-link .icon { font-size: 1rem; width: 20px; text-align: center; }
    .sidebar-divider { height: 1px; background: #f0f0f0; margin: 6px 0; }

    /* ── Content panels ── */
    .account-content { min-width: 0; }
    .account-panel { display: none; }
    .account-panel.active { display: block; }

    .panel-head { margin-bottom: 22px; }
    .panel-head h2 { font-size: 1.1rem; font-weight: bold; color: #1a1a2e; }
    .panel-head p  { font-size: 0.84rem; color: #aaa; margin-top: 4px; }

    /* ── Info card ── */
    .info-card { background: #fff; border-radius: 8px; padding: 24px 28px; box-shadow: 0 1px 6px rgba(0,0,0,.07); margin-bottom: 18px; }
    .card-title { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: #aaa; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #f0f0f0; }
    .info-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f5f5f5; font-size: 0.88rem; }
    .info-row:last-child { border-bottom: none; }
    .info-label { color: #888; }
    .info-value { font-weight: bold; color: #1a1a2e; }

    /* ── Credit ── */
    .credit-numbers { display: flex; gap: 32px; margin-bottom: 20px; flex-wrap: wrap; }
    .credit-number .label { font-size: 0.78rem; color: #aaa; margin-bottom: 4px; }
    .credit-number .value { font-size: 1.4rem; font-weight: bold; }
    .credit-number.green .value { color: #27ae60; }
    .credit-number.red   .value { color: #e74c3c; }
    .credit-number.dark  .value { color: #1a1a2e; }
    .credit-bar-info { display: flex; justify-content: space-between; font-size: 0.8rem; color: #aaa; margin-bottom: 6px; }
    .credit-bar-track { background: #ecf0f1; border-radius: 6px; height: 12px; overflow: hidden; }
    .credit-bar-fill { height: 100%; border-radius: 6px; background: #27ae60; transition: width 0.5s; }
    .credit-bar-fill.warn   { background: #f39c12; }
    .credit-bar-fill.danger { background: #e74c3c; }

    /* ── Orders in account ── */
    .order-row { cursor: pointer; }
    .order-row:hover td { background: #f9f9f9; }

    /* ── Members & Roles ── */
    .member-card { background: #fff; border-radius: 8px; padding: 14px 18px; box-shadow: 0 1px 6px rgba(0,0,0,.07); margin-bottom: 10px; display: flex; align-items: center; gap: 14px; }
    .member-avatar { width: 36px; height: 36px; background: #1a1a2e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 0.78rem; font-weight: bold; flex-shrink: 0; }
    .member-info { flex: 1; min-width: 0; }
    .member-info .name  { font-size: 0.9rem; font-weight: bold; color: #1a1a2e; }
    .member-info .email { font-size: 0.79rem; color: #aaa; }
    .member-info .roles-list { font-size: 0.79rem; color: #888; margin-top: 3px; }

    .role-card { background: #fff; border-radius: 8px; padding: 14px 18px; box-shadow: 0 1px 6px rgba(0,0,0,.07); margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .role-card .role-name { font-weight: bold; font-size: 0.9rem; }
    .role-card .perm-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px; }
    .perm-tag { background: #eef2ff; color: #4f8ef7; border-radius: 4px; padding: 1px 7px; font-size: 0.75rem; }

    /* ── Modal ── */
    .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:200; display:none; align-items:center; justify-content:center; }
    .modal-overlay.open { display:flex; }
    .modal-box { background:#fff; border-radius:10px; padding:28px 28px 24px; width:480px; max-width:96vw; max-height:90vh; overflow-y:auto; }
    .modal-box h3 { font-size:1rem; font-weight:bold; margin-bottom:18px; }
    .modal-footer { display:flex; gap:8px; justify-content:flex-end; margin-top:20px; }
    .perm-check { display:flex; align-items:center; gap:8px; padding:6px 0; font-size:0.87rem; border-bottom:1px solid #f5f5f5; }
    .perm-check:last-child { border-bottom:none; }
    .perm-check input { width:16px; height:16px; cursor:pointer; }
</style>
@endsection

@section('content')
<div class="container">
    <div id="loading" style="text-align:center;padding:60px;color:#bbb">A carregar...</div>

    <div id="wrap" style="display:none">
        <div class="account-wrap">

            {{-- ── Sidebar ── --}}
            <aside class="account-sidebar">
                <div class="sidebar-user">
                    <div class="user-greeting">Bem-vindo,</div>
                    <div class="user-name" id="s-name">—</div>
                    <div class="user-role" id="s-role"></div>
                </div>
                <nav class="sidebar-nav">
                    <a class="sidebar-link active" data-panel="panel-profile">
                        <span class="icon">👤</span> A Minha Conta
                    </a>
                    <a class="sidebar-link" data-panel="panel-orders">
                        <span class="icon">📦</span> As Minhas Encomendas
                    </a>
                    <div class="sidebar-divider"></div>
                    <a class="sidebar-link" data-panel="panel-company">
                        <span class="icon">🏢</span> Empresa
                    </a>
                    <a class="sidebar-link" id="link-members" data-panel="panel-members" style="display:none">
                        <span class="icon">👥</span> Utilizadores
                    </a>
                    <a class="sidebar-link" id="link-roles" data-panel="panel-roles" style="display:none">
                        <span class="icon">🔑</span> Perfis de Acesso
                    </a>
                </nav>
            </aside>

            {{-- ── Content area ── --}}
            <div class="account-content">

                {{-- Panel: Profile --}}
                <div class="account-panel active" id="panel-profile">
                    <div class="panel-head">
                        <h2>A Minha Conta</h2>
                        <p>Informações pessoais da sua conta.</p>
                    </div>
                    <div class="info-card">
                        <div class="card-title">Dados Pessoais</div>
                        <div class="info-row"><span class="info-label">Nome</span><span class="info-value" id="p-name">—</span></div>
                        <div class="info-row"><span class="info-label">Email</span><span class="info-value" id="p-email">—</span></div>
                        <div class="info-row"><span class="info-label">Empresa</span><span class="info-value" id="p-company">—</span></div>
                        <div class="info-row"><span class="info-label">Perfil</span><span class="info-value" id="p-role">—</span></div>
                    </div>
                    <div class="info-card">
                        <div class="card-title">Editar Perfil</div>
                        <form id="profile-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Primeiro Nome</label>
                                    <input type="text" id="f-first-name">
                                </div>
                                <div class="form-group">
                                    <label>Último Nome</label>
                                    <input type="text" id="f-last-name">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" id="f-email">
                            </div>
                            <div class="card-title" style="margin-top:16px">Alterar Password</div>
                            <div class="form-group">
                                <label>Password Atual</label>
                                <input type="password" id="f-current-password" placeholder="Deixar em branco para não alterar">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Nova Password</label>
                                    <input type="password" id="f-password">
                                </div>
                                <div class="form-group">
                                    <label>Confirmar Password</label>
                                    <input type="password" id="f-password-confirmation">
                                </div>
                            </div>
                            <button type="submit" class="btn-primary">Guardar Alterações</button>
                        </form>
                    </div>
                </div>

                {{-- Panel: Orders --}}
                <div class="account-panel" id="panel-orders">
                    <div class="panel-head">
                        <h2>As Minhas Encomendas</h2>
                        <p>Histórico de todas as encomendas.</p>
                    </div>
                    <div class="info-card" style="padding: 0; overflow: hidden;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Estado</th>
                                    <th>Total</th>
                                    <th>Notas</th>
                                    <th>Data</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="orders-tbody">
                                <tr><td colspan="6" class="loading-cell">A carregar...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Panel: Company --}}
                <div class="account-panel" id="panel-company">
                    <div class="panel-head">
                        <h2>Empresa</h2>
                        <p>Dados comerciais e condições de crédito.</p>
                    </div>
                    <div class="info-card">
                        <div class="card-title">Dados da Empresa</div>
                        <div class="info-row"><span class="info-label">Nome</span><span class="info-value" id="c-name">—</span></div>
                        <div class="info-row"><span class="info-label">NIF</span><span class="info-value" id="c-nif">—</span></div>
                        <div class="info-row"><span class="info-label">Morada</span><span class="info-value" id="c-address">—</span></div>
                        <div class="info-row"><span class="info-label">Telefone</span><span class="info-value" id="c-phone">—</span></div>
                        <div class="info-row"><span class="info-label">Grupo de Cliente</span><span class="info-value" id="c-group">—</span></div>
                        <div class="info-row"><span class="info-label">Estado</span><span class="info-value" id="c-status">—</span></div>
                        <div class="info-row"><span class="info-label">Prazo de Pagamento</span><span class="info-value" id="c-days">—</span></div>
                    </div>
                    <div class="info-card" id="credit-card">
                        <div class="card-title">Crédito Disponível</div>
                        <div class="credit-numbers">
                            <div class="credit-number dark"><div class="label">Limite</div><div class="value" id="c-limit">—</div></div>
                            <div class="credit-number red">  <div class="label">Crédito Usado</div><div class="value" id="c-used">—</div></div>
                            <div class="credit-number green"><div class="label">Disponível</div><div class="value" id="c-avail">—</div></div>
                        </div>
                        <div class="credit-bar-info">
                            <span>Utilização de crédito</span>
                            <span id="c-pct"></span>
                        </div>
                        <div class="credit-bar-track">
                            <div class="credit-bar-fill" id="c-bar" style="width:0%"></div>
                        </div>
                    </div>
                </div>

                {{-- Panel: Members (admin or company.users permission) --}}
                <div class="account-panel" id="panel-members">
                    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:flex-start">
                        <div>
                            <h2>Utilizadores da Empresa</h2>
                            <p>Gerir membros e atribuir perfis de acesso.</p>
                        </div>
                        <button class="btn-primary" id="invite-btn">+ Convidar Utilizador</button>
                    </div>
                    <div id="members-list">
                        <div style="text-align:center;padding:40px;color:#bbb">A carregar...</div>
                    </div>
                </div>

                {{-- Panel: Roles (company admin only) --}}
                <div class="account-panel" id="panel-roles">
                    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:flex-start">
                        <div>
                            <h2>Perfis de Acesso</h2>
                            <p>Criar e configurar perfis com permissões específicas.</p>
                        </div>
                        <button class="btn-primary" id="new-role-btn">+ Novo Perfil</button>
                    </div>
                    <div id="roles-list">
                        <div style="text-align:center;padding:40px;color:#bbb">A carregar...</div>
                    </div>
                </div>

            </div>{{-- /.account-content --}}
        </div>{{-- /.account-wrap --}}
    </div>{{-- /#wrap --}}
</div>

{{-- ── Invite Member Modal ── --}}
<div class="modal-overlay" id="invite-modal">
    <div class="modal-box">
        <h3>Convidar Utilizador</h3>
        <div class="form-row">
            <div class="form-group">
                <label>Primeiro Nome *</label>
                <input type="text" id="inv-first-name">
            </div>
            <div class="form-group">
                <label>Último Nome *</label>
                <input type="text" id="inv-last-name">
            </div>
        </div>
        <div class="form-group">
            <label>Email *</label>
            <input type="email" id="inv-email">
        </div>
        <div class="form-group" id="inv-roles-group">
            <label>Perfil de Acesso</label>
            <select id="inv-role">
                <option value="">— Sem perfil —</option>
            </select>
        </div>
        <p style="font-size:0.8rem;color:#aaa;margin-top:4px">
            Uma password será gerada automaticamente e enviada por email.
        </p>
        <div class="modal-footer">
            <button class="btn-secondary" id="invite-cancel-btn">Cancelar</button>
            <button class="btn-primary" id="invite-save-btn">Convidar</button>
        </div>
    </div>
</div>

{{-- ── Role Modal ── --}}
<div class="modal-overlay" id="role-modal">
    <div class="modal-box">
        <h3 id="modal-title">Novo Perfil de Acesso</h3>
        <div class="form-group">
            <label>Nome do Perfil *</label>
            <input type="text" id="modal-role-name" placeholder="Ex: Comprador, Gestor">
        </div>
        <div style="margin-bottom:8px;font-size:0.8rem;font-weight:bold;color:#555">Permissões</div>
        <div id="modal-permissions"></div>
        <div class="modal-footer">
            <button class="btn-secondary" id="modal-cancel-btn">Cancelar</button>
            <button class="btn-primary" id="modal-save-btn">Guardar</button>
        </div>
    </div>
</div>

{{-- ── Assign Roles Modal ── --}}
<div class="modal-overlay" id="assign-modal">
    <div class="modal-box">
        <h3>Atribuir Perfis — <span id="assign-user-name"></span></h3>
        <div id="assign-roles-list"></div>
        <div class="modal-footer">
            <button class="btn-secondary" id="assign-cancel-btn">Cancelar</button>
            <button class="btn-primary" id="assign-save-btn">Guardar</button>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
let _me = null;
let _allPerms = [];
let _allRoles = [];
let _editingRoleId = null;
let _assigningUserId = null;

function pageInit() {
    apiFetch('GET', '/me').done(function (res) {
        _me = res.data ?? res;
        fillProfile(_me);
        $('#loading').hide();
        $('#wrap').show();
    }).fail(() => flash('Erro ao carregar dados.', true));
}

// ── Sidebar navigation ─────────────────────────────────────────
$(document).on('click', '.sidebar-link[data-panel]', function () {
    const panel = $(this).data('panel');
    $('.sidebar-link').removeClass('active');
    $(this).addClass('active');
    $('.account-panel').removeClass('active');
    $('#' + panel).addClass('active');

    if (panel === 'panel-orders' && !$(this).data('loaded')) {
        $(this).data('loaded', true);
        loadOrders();
    }
    if (panel === 'panel-company' && _me) {
        fillCompany(_me.company);
    }
    if (panel === 'panel-members' && !$(this).data('loaded')) {
        $(this).data('loaded', true);
        loadMembers();
    }
    if (panel === 'panel-roles' && !$(this).data('loaded')) {
        $(this).data('loaded', true);
        loadRoles();
    }
});

// ── Fill profile ───────────────────────────────────────────────
function fillProfile(u) {
    const roleLbl = u.is_company_admin ? 'Admin Empresa' : 'Utilizador';

    $('#s-name').text(u.name);
    $('#s-role').text(roleLbl);

    $('#p-name').text(u.name);
    $('#p-email').text(u.email);
    $('#p-company').text(u.company?.name || '—');
    $('#p-role').text(roleLbl);

    $('#f-first-name').val(u.first_name);
    $('#f-last-name').val(u.last_name);
    $('#f-email').val(u.email);

    // Admin sees everything; users with company.users see members panel
    if (u.is_company_admin) {
        $('#link-members').show();
        $('#link-roles').show();
    } else if (u.permissions && u.permissions.includes('company.users')) {
        $('#link-members').show();
    }
}

// ── Edit profile form ──────────────────────────────────────────
$('#profile-form').on('submit', function (e) {
    e.preventDefault();

    const payload = {
        first_name: $('#f-first-name').val().trim(),
        last_name:  $('#f-last-name').val().trim(),
        email:      $('#f-email').val().trim(),
    };

    const currentPw = $('#f-current-password').val();
    const newPw     = $('#f-password').val();
    if (currentPw || newPw) {
        payload.current_password      = currentPw;
        payload.password              = newPw;
        payload.password_confirmation = $('#f-password-confirmation').val();
    }

    const $btn = $(this).find('button[type=submit]').prop('disabled', true).text('A guardar...');

    apiFetch('PATCH', '/me', payload).done(function (res) {
        _me = res.data ?? res;
        fillProfile(_me);
        $('#f-current-password, #f-password, #f-password-confirmation').val('');
        flash('Perfil atualizado com sucesso.');
    }).fail(function (xhr) {
        const errors = xhr.responseJSON?.errors;
        const msg = errors ? Object.values(errors).flat().join(' ') : (xhr.responseJSON?.message || 'Erro ao guardar.');
        flash(msg, true);
    }).always(function () {
        $btn.prop('disabled', false).text('Guardar Alterações');
    });
});

// ── Fill company panel ─────────────────────────────────────────
const statusMap = { pending: 'Pendente', approved: 'Aprovada', rejected: 'Rejeitada' };

function fillCompany(company) {
    if (!company) {
        $('#c-name, #c-nif, #c-address, #c-phone, #c-group, #c-status, #c-days').text('—');
        $('#credit-card').hide();
        return;
    }

    const parts = [company.street, company.city, company.postcode].filter(Boolean);
    $('#c-name').text(company.name || '—');
    $('#c-nif').text(company.nif || '—');
    $('#c-address').text(parts.join(', ') || '—');
    $('#c-phone').text(company.telephone || '—');
    $('#c-group').text(company.group || '—');
    $('#c-status').text(statusMap[company.status] || company.status || '—');

    const credit = company.credit;
    if (credit) {
        $('#c-days').text(credit.payment_days + ' dias');
        $('#c-limit').text(fmt(credit.credit_limit));
        $('#c-used').text(fmt(credit.balance));
        $('#c-avail').text(fmt(credit.available));

        const limit = parseFloat(credit.credit_limit) || 0;
        const used  = parseFloat(credit.balance) || 0;
        const pct   = limit > 0 ? Math.min((used / limit) * 100, 100) : 0;

        $('#c-pct').text(pct.toFixed(1) + '%');
        $('#c-bar').css('width', pct + '%')
            .removeClass('warn danger')
            .toggleClass('warn',   pct >= 70 && pct < 90)
            .toggleClass('danger', pct >= 90);

        $('#credit-card').show();
    } else {
        $('#c-days').text('—');
        $('#credit-card').hide();
    }
}

// ── Load orders ────────────────────────────────────────────────
function loadOrders() {
    const orderStatusMap = {
        draft: 'Rascunho', submitted: 'Submetida', approved: 'Aprovada',
        preparing: 'Em Preparação', shipped: 'Expedida', cancelled: 'Cancelada',
    };

    apiFetch('GET', '/orders').done(function (res) {
        const rows   = res.data || res;
        const $tbody = $('#orders-tbody').empty();

        if (!rows.length) {
            $tbody.append('<tr><td colspan="6" class="empty-cell">Sem encomendas.</td></tr>');
            return;
        }

        rows.forEach(o => {
            const status = o.status || '';
            $tbody.append(`
                <tr class="order-row" data-id="${o.id}" style="cursor:pointer">
                    <td><strong>#${o.id}</strong></td>
                    <td><span class="badge badge-${status}">${orderStatusMap[status] || status}</span></td>
                    <td>${fmt(o.total)}</td>
                    <td style="color:#aaa;font-size:0.82rem">${o.notes || '—'}</td>
                    <td style="color:#888;font-size:0.82rem">${o.created_at ? o.created_at.substring(0,10) : '—'}</td>
                    <td><a href="/loja/encomendas/${o.id}" style="font-size:0.82rem;color:#4f8ef7">Ver</a></td>
                </tr>
            `);
        });

        $('#orders-tbody .order-row').on('click', function () {
            window.location.href = '/loja/encomendas/' + $(this).data('id');
        });
    }).fail(() => {
        $('#orders-tbody').html('<tr><td colspan="6" class="empty-cell">Erro ao carregar.</td></tr>');
    });
}

// ── Members panel ──────────────────────────────────────────────
function loadMembers() {
    $.when(
        apiFetch('GET', '/company/members'),
        apiFetch('GET', '/company/roles')
    ).done(function (mRes, rRes) {
        _allRoles = rRes[0];
        const members = mRes[0];
        const $list   = $('#members-list').empty();

        if (!members.length) {
            $list.html('<p style="color:#aaa;text-align:center;padding:32px">Sem utilizadores na empresa.</p>');
            return;
        }

        members.forEach(u => {
            const initials = (u.name || '').split(' ').map(w => w[0]).slice(0,2).join('').toUpperCase();
            const roleNames = (u.roles || []).join(', ') || '—';
            const isAdmin   = u.is_admin;

            $list.append(`
                <div class="member-card">
                    <div class="member-avatar">${initials}</div>
                    <div class="member-info">
                        <div class="name">${u.name} ${isAdmin ? '<span class="badge badge-approved" style="font-size:0.7rem;padding:1px 7px">Admin</span>' : ''}</div>
                        <div class="email">${u.email}</div>
                        <div class="roles-list">Perfis: ${roleNames}</div>
                    </div>
                    ${!isAdmin ? `
                    <div style="display:flex;gap:6px">
                        <button class="btn-sm assign-btn" data-id="${u.id}" data-name="${u.name}" data-roles='${JSON.stringify(u.role_ids || [])}'>Perfis</button>
                        <button class="btn-danger remove-btn" data-id="${u.id}">Remover</button>
                    </div>` : ''}
                </div>
            `);
        });

        $list.find('.assign-btn').on('click', function () {
            openAssignModal($(this).data('id'), $(this).data('name'), $(this).data('roles'));
        });
        $list.find('.remove-btn').on('click', function () {
            const id = $(this).data('id');
            if (!confirm('Remover este utilizador da empresa?')) return;
            apiFetch('DELETE', '/company/members/' + id)
                .done(() => { flash('Utilizador removido.'); loadMembers(); })
                .fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao remover.', true));
        });
    }).fail(() => flash('Erro ao carregar utilizadores.', true));
}

// ── Roles panel ────────────────────────────────────────────────
function loadRoles() {
    apiFetch('GET', '/company/permissions').done(function (perms) {
        _allPerms = perms;
    });

    apiFetch('GET', '/company/roles').done(function (roles) {
        _allRoles = roles;
        const $list = $('#roles-list').empty();

        if (!roles.length) {
            $list.html('<p style="color:#aaa;text-align:center;padding:32px">Sem perfis criados. Crie o primeiro perfil.</p>');
            return;
        }

        roles.forEach(r => {
            const permTags = (r.permissions || []).map(p => `<span class="perm-tag">${p.permission}</span>`).join('');
            $list.append(`
                <div class="role-card" data-id="${r.id}">
                    <div style="flex:1">
                        <div class="role-name">${r.name}</div>
                        <div class="perm-tags">${permTags || '<span style="color:#bbb;font-size:0.8rem">Sem permissões</span>'}</div>
                    </div>
                    <div style="display:flex;gap:6px;flex-shrink:0">
                        <button class="btn-sm edit-role-btn" data-id="${r.id}" data-name="${r.name}" data-perms='${JSON.stringify((r.permissions||[]).map(p=>p.permission))}'>Editar</button>
                        <button class="btn-danger delete-role-btn" data-id="${r.id}" data-name="${r.name}">Apagar</button>
                    </div>
                </div>
            `);
        });

        $list.find('.edit-role-btn').on('click', function () {
            openRoleModal($(this).data('id'), $(this).data('name'), $(this).data('perms'));
        });
        $list.find('.delete-role-btn').on('click', function () {
            const id   = $(this).data('id');
            const name = $(this).data('name');
            if (!confirm(`Apagar perfil "${name}"?`)) return;
            apiFetch('DELETE', '/company/roles/' + id)
                .done(() => { flash('Perfil apagado.'); loadRoles(); })
                .fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao apagar.', true));
        });
    }).fail(() => flash('Erro ao carregar perfis.', true));
}

// ── Invite member modal ────────────────────────────────────────
$('#invite-btn').on('click', function () {
    $('#inv-first-name, #inv-last-name, #inv-email').val('');

    const $roleSelect = $('#inv-role').empty().append('<option value="">— Sem perfil —</option>');
    _allRoles.forEach(r => $roleSelect.append(`<option value="${r.id}">${r.name}</option>`));
    $('#inv-roles-group').toggle(_allRoles.length > 0);

    $('#invite-modal').addClass('open');
    $('#inv-first-name').focus();
});

$('#invite-cancel-btn, #invite-modal').on('click', function (e) {
    if (e.target === this) $('#invite-modal').removeClass('open');
});

$('#invite-save-btn').on('click', function () {
    const first_name = $('#inv-first-name').val().trim();
    const last_name  = $('#inv-last-name').val().trim();
    const email      = $('#inv-email').val().trim();

    if (!first_name || !last_name || !email) {
        flash('Preencha todos os campos obrigatórios.', true);
        return;
    }

    const roleId   = $('#inv-role').val();
    const role_ids = roleId ? [parseInt(roleId)] : [];

    $(this).prop('disabled', true);
    apiFetch('POST', '/company/members', { first_name, last_name, email, role_ids })
        .done(function () {
            flash('Utilizador convidado. Email enviado com credenciais.');
            $('#invite-modal').removeClass('open');
            loadMembers();
            $('[data-panel="panel-members"]').removeData('loaded');
        })
        .fail(function (xhr) {
            const errors = xhr.responseJSON?.errors;
            const msg = errors ? Object.values(errors).flat().join(' ') : (xhr.responseJSON?.message || 'Erro ao convidar.');
            flash(msg, true);
        })
        .always(() => $('#invite-save-btn').prop('disabled', false));
});

$('#new-role-btn').on('click', () => openRoleModal(null, '', []));

function openRoleModal(id, name, perms) {
    _editingRoleId = id;
    $('#modal-title').text(id ? 'Editar Perfil' : 'Novo Perfil de Acesso');
    $('#modal-role-name').val(name || '');

    const $permsDiv = $('#modal-permissions').empty();
    const permLabels = {
        'orders.view':   'Ver encomendas',
        'orders.create': 'Criar encomendas',
        'orders.submit': 'Submeter encomendas',
        'orders.cancel': 'Cancelar encomendas',
        'company.users': 'Gerir utilizadores',
    };

    (_allPerms.length ? _allPerms : Object.keys(permLabels)).forEach(p => {
        const checked = perms.includes ? perms.includes(p) : false;
        $permsDiv.append(`
            <label class="perm-check">
                <input type="checkbox" value="${p}" ${checked ? 'checked' : ''}>
                <span>${permLabels[p] || p}</span>
            </label>
        `);
    });

    $('#role-modal').addClass('open');
    $('#modal-role-name').focus();
}

$('#modal-cancel-btn, #role-modal').on('click', function (e) {
    if (e.target === this) $('#role-modal').removeClass('open');
});

$('#modal-save-btn').on('click', function () {
    const name  = $('#modal-role-name').val().trim();
    if (!name) { flash('Nome do perfil é obrigatório.', true); return; }

    const permissions = [];
    $('#modal-permissions input:checked').each(function () { permissions.push($(this).val()); });

    const method = _editingRoleId ? 'PATCH' : 'POST';
    const url    = _editingRoleId ? '/company/roles/' + _editingRoleId : '/company/roles';

    $(this).prop('disabled', true);
    apiFetch(method, url, { name, permissions }).done(function () {
        flash(_editingRoleId ? 'Perfil atualizado.' : 'Perfil criado.');
        $('#role-modal').removeClass('open');
        loadRoles();
        $('[data-panel="panel-roles"]').removeData('loaded');
        $('[data-panel="panel-members"]').removeData('loaded');
    }).fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao guardar.', true))
      .always(() => $('#modal-save-btn').prop('disabled', false));
});

// ── Assign roles modal ─────────────────────────────────────────
function openAssignModal(userId, userName, currentRoleIds) {
    _assigningUserId = userId;
    $('#assign-user-name').text(userName);

    const $list = $('#assign-roles-list').empty();
    if (!_allRoles.length) {
        $list.html('<p style="color:#aaa;font-size:0.85rem">Sem perfis criados. Crie primeiro um perfil.</p>');
    } else {
        _allRoles.forEach(r => {
            const checked = currentRoleIds.includes(r.id);
            $list.append(`
                <label class="perm-check">
                    <input type="checkbox" value="${r.id}" ${checked ? 'checked' : ''}>
                    <span>${r.name}</span>
                </label>
            `);
        });
    }

    $('#assign-modal').addClass('open');
}

$('#assign-cancel-btn, #assign-modal').on('click', function (e) {
    if (e.target === this) $('#assign-modal').removeClass('open');
});

$('#assign-save-btn').on('click', function () {
    const role_ids = [];
    $('#assign-roles-list input:checked').each(function () { role_ids.push(parseInt($(this).val())); });

    $(this).prop('disabled', true);
    apiFetch('PATCH', '/company/members/' + _assigningUserId + '/roles', { role_ids })
        .done(() => { flash('Perfis atualizados.'); $('#assign-modal').removeClass('open'); loadMembers(); })
        .fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao guardar.', true))
        .always(() => $('#assign-save-btn').prop('disabled', false));
});
</script>
@endsection
