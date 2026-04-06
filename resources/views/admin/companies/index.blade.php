@extends('layouts.admin')

@section('title', 'Empresas')
@section('nav_companies', 'active')

@section('styles')
<style>
.badge-pending  { background: #fef9e7; color: #f39c12; }
.badge-approved { background: #eafaf1; color: #27ae60; }
.badge-rejected { background: #fdedec; color: #e74c3c; }
.status-actions { display:flex; gap:4px; align-items:center; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-head">
        <h2>Empresas</h2>
        <a href="{{ url('/admin/companies/create') }}" class="btn-primary">+ Nova Empresa</a>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Nome</th>
                <th>NIF</th>
                <th>Cidade</th>
                <th>Grupo</th>
                <th>Estado</th>
                <th>Limite Crédito</th>
                <th>Disponível</th>
                <th>Clientes</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="companies-body">
            <tr><td colspan="10" class="loading-cell">A carregar...</td></tr>
        </tbody>
    </table>
</div>
@endsection

@section('scripts')
<script>
const statusLabel = { pending: 'Pendente', approved: 'Aprovada', rejected: 'Rejeitada' };

function pageInit() {
    loadCompanies();
}

function loadCompanies() {
    apiFetch('GET', '/companies').done(function (res) {
        const tbody = $('#companies-body').empty();

        if (!res.data.length) {
            tbody.append('<tr><td colspan="10" class="empty-cell">Nenhuma empresa encontrada.</td></tr>');
            return;
        }

        res.data.forEach(c => {
            const credit = c.credit  || {};
            const addr   = c.address || {};
            const st     = c.status || 'pending';

            tbody.append(`
                <tr>
                    <td style="color:#999">${c.id}</td>
                    <td><strong>${c.name}</strong></td>
                    <td>${c.nif || '—'}</td>
                    <td>${addr.city || '—'}</td>
                    <td>${c.group ? `<span class="badge badge-default">${c.group}</span>` : '—'}</td>
                    <td><span class="badge badge-${st}" data-id="${c.id}">${statusLabel[st] || st}</span></td>
                    <td>${fmt(credit.credit_limit)}</td>
                    <td style="color:#27ae60">${fmt(credit.available)}</td>
                    <td style="text-align:center">${c.customers_count ?? '—'}</td>
                    <td>
                        <div class="cell-actions">
                            ${st !== 'approved' ? `<button class="btn-sm approve-btn" data-id="${c.id}">Aprovar</button>` : ''}
                            ${st !== 'rejected' ? `<button class="btn-danger reject-btn" data-id="${c.id}">Rejeitar</button>` : ''}
                            <a href="/admin/companies/${c.id}/edit" class="btn-sm">Editar</a>
                        </div>
                    </td>
                </tr>
            `);
        });

        tbody.find('.approve-btn').on('click', function () {
            updateStatus($(this).data('id'), 'approved');
        });
        tbody.find('.reject-btn').on('click', function () {
            updateStatus($(this).data('id'), 'rejected');
        });
    }).fail(() => flash('Erro ao carregar empresas.', true));
}

function updateStatus(id, status) {
    apiFetch('PATCH', '/companies/' + id + '/status', { status })
        .done(() => { flash('Estado atualizado.'); loadCompanies(); })
        .fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao atualizar estado.', true));
}
</script>
@endsection
