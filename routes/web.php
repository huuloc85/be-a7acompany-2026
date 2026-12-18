<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! app()->environment('local') || ! in_array(request()->ip(), ['127.0.0.1', '::1'], true)) {
        return response('A7A API');
    }

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))
        ->sortBy(fn ($route) => $route->uri());

    return view('api', compact('routes'));
})->name('login');

Route::redirect('/admin/home', '/')->name('admin.home');
