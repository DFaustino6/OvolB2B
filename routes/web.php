<?php

use Illuminate\Support\Facades\Route;

// Customer portal — new page-based frontend
Route::get('/loja/login',                fn() => view('frontend.login'));
Route::get('/loja',                      fn() => view('frontend.catalog.index'));
Route::get('/loja/carrinho',             fn() => view('frontend.cart.index'));
Route::get('/loja/encomendas',           fn() => view('frontend.orders.index'));
Route::get('/loja/encomendas/{id}',      fn() => view('frontend.orders.show'));
Route::get('/loja/conta',                fn() => view('frontend.account.index'));

// Legacy single-page fallback (keep until fully migrated)
Route::get('/', fn() => redirect('/loja'));

// Admin backoffice
Route::get('/admin/login',           fn() => view('admin.login'));
Route::get('/admin',                 fn() => view('admin.dashboard'));
Route::get('/admin/customer-groups', fn() => view('admin.customer_groups.index'));

// Companies
Route::get('/admin/companies',           fn() => view('admin.companies.index'));
Route::get('/admin/companies/create',    fn() => view('admin.companies.create'));
Route::get('/admin/companies/{id}/edit', fn() => view('admin.companies.edit'));

// Customers
Route::get('/admin/customers',           fn() => view('admin.customers.index'));
Route::get('/admin/customers/create',    fn() => view('admin.customers.create'));
Route::get('/admin/customers/{id}/edit', fn() => view('admin.customers.edit'));

// Orders
Route::get('/admin/orders',           fn() => view('admin.orders.index'));
Route::get('/admin/orders/{id}',      fn() => view('admin.orders.show'));

// Catalog — Products
Route::get('/admin/catalog/products',           fn() => view('admin.catalog.products.index'));
Route::get('/admin/catalog/products/create',    fn() => view('admin.catalog.products.create'));
Route::get('/admin/catalog/products/{id}/edit', fn() => view('admin.catalog.products.edit'));

// Catalog — Categories (single-page tree+form)
Route::get('/admin/catalog/categories',           fn() => view('admin.catalog.categories.index'));
Route::get('/admin/catalog/categories/create',    fn() => redirect('/admin/catalog/categories'));
Route::get('/admin/catalog/categories/{id}/edit', fn() => redirect('/admin/catalog/categories'));
