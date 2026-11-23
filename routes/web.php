<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Legacy URL compatibility
|--------------------------------------------------------------------------
|
| The panel now lives at the root of the domain, so its routes own /cases,
| /customers, /contacts, /users, /plugins and /activity. Only the old /deals
| addresses, the former /clients addresses and the previous /admin prefix
| need redirects.
|
*/

Route::redirect('/deals', '/cases');
Route::redirect('/deals/create', '/cases/create');
Route::get('/deals/{id}', fn (string $id) => redirect('/cases/'.$id));
Route::get('/deals/{id}/edit', fn (string $id) => redirect('/cases/'.$id.'/edit'));

Route::redirect('/clients', '/customers', 301);
Route::redirect('/clients/create', '/customers/create', 301);
Route::get('/clients/{id}', fn (string $id) => redirect('/customers/'.$id, 301))->whereNumber('id');
Route::get('/clients/{id}/edit', fn (string $id) => redirect('/customers/'.$id.'/edit', 301))->whereNumber('id');

Route::redirect('/users', '/settings/users');
Route::redirect('/users/create', '/settings/users/create');
Route::get('/users/{id}', fn (string $id) => redirect('/settings/users/'.$id.'/edit'));
Route::redirect('/plugins', '/settings/plugins');
Route::redirect('/activity', '/settings/activity');

Route::redirect('/admin', '/');
Route::get('/admin/{any}', fn (string $any) => redirect('/'.$any))->where('any', '.*');
