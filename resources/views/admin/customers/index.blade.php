@extends('layouts.admin')

@section('title', 'Clientes')
@section('nav_customers', 'active')

@section('content')
<div class="container">
    <div class="page-head">
        <h2>Clientes</h2>
        <a href="{{ url('/admin/customers/create') }}" class="btn-primary">+ Novo Cliente</a>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Nome</th>
                <th>Email</th>
                <th>Empresa</th>
                <th>Grupo</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="customers-body">
            <tr><td colspan="6" class="loading-cell">A carregar...</td></tr>
        </tbody>
    </table>
</div>
@endsection

@section('scripts')
<script>
function pageInit() {
    apiFetch('GET', '/customers').done(function (res) {
        const tbody = $('#customers-body').empty();

        if (!res.data.length) {
            tbody.append('<tr><td colspan="6" class="empty-cell">Nenhum cliente encontrado.</td></tr>');
            return;
        }

        res.data.forEach(cu => {
            const company   = cu.company?.name  || '—';
            const group     = cu.company?.group || '—';
            tbody.append(`
                <tr>
                    <td style="color:#999">${cu.id}</td>
                    <td>${cu.name}${cu.is_company_admin ? ' <span class="badge badge-approved" style="font-size:0.7rem">Admin</span>' : ''}</td>
                    <td style="color:#666">${cu.email}</td>
                    <td>${company}</td>
                    <td>${group !== '—' ? `<span class="badge badge-default">${group}</span>` : '—'}</td>
                    <td>
                        <div class="cell-actions">
                            <a href="/admin/customers/${cu.id}/edit" class="btn-sm">Editar</a>
                            <button class="btn-danger delete-customer"
                                data-id="${cu.id}" data-name="${cu.name}">Apagar</button>
                        </div>
                    </td>
                </tr>
            `);
        });
    }).fail(() => flash('Erro ao carregar clientes.', true));
}

$(document).on('click', '.delete-customer', function () {
    const id   = $(this).data('id');
    const name = $(this).data('name');
    if (!confirm(`Apagar o cliente "${name}"? Esta acção não pode ser desfeita.`)) return;

    apiFetch('DELETE', '/customers/' + id).done(function () {
        flash('Cliente apagado.');
        pageInit();
    }).fail(xhr => flash(xhr.responseJSON?.message || 'Erro ao apagar.', true));
});
</script>
@endsection
