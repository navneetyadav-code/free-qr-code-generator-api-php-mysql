<?php

declare(strict_types=1);

return [
    ['GET', '/', 'DashboardController@index', ['auth']],
    ['GET', '/login', 'AuthController@loginForm', ['guest']],
    ['POST', '/login', 'AuthController@login', ['guest']],
    ['GET', '/register', 'AuthController@registerForm', ['guest']],
    ['POST', '/register', 'AuthController@register', ['guest']],
    ['POST', '/logout', 'AuthController@logout', ['auth']],

    ['GET', '/dashboard', 'DashboardController@index', ['auth']],
    ['GET', '/analytics', 'DashboardController@analytics', ['auth']],

    ['GET', '/qr-codes', 'QrCodeController@index', ['auth']],
    ['GET', '/qr-codes/create', 'QrCodeController@create', ['auth']],
    ['POST', '/qr-codes', 'QrCodeController@store', ['auth']],
    ['GET', '/qr-codes/{id}', 'QrCodeController@show', ['auth']],
    ['GET', '/qr-codes/{id}/edit', 'QrCodeController@edit', ['auth']],
    ['POST', '/qr-codes/{id}/update', 'QrCodeController@update', ['auth']],
    ['POST', '/qr-codes/{id}/delete', 'QrCodeController@destroy', ['auth']],
    ['POST', '/qr-codes/{id}/duplicate', 'QrCodeController@duplicate', ['auth']],
    ['POST', '/qr-codes/bulk-upload', 'QrCodeController@bulkUpload', ['auth']],
    ['POST', '/qr-codes/export-zip', 'QrCodeController@exportZip', ['auth']],
    ['GET', '/qr-codes/{id}/download/{format}', 'QrCodeController@download', ['auth']],

    ['GET', '/admin/users', 'AdminController@users', ['auth', 'admin']],
    ['GET', '/admin/users/create', 'AdminController@createUser', ['auth', 'admin']],
    ['POST', '/admin/users', 'AdminController@storeUser', ['auth', 'admin']],
    ['GET', '/admin/users/{id}/edit', 'AdminController@editUser', ['auth', 'admin']],
    ['POST', '/admin/users/{id}/update', 'AdminController@updateUser', ['auth', 'admin']],
    ['POST', '/admin/users/{id}/delete', 'AdminController@deleteUser', ['auth', 'admin']],
    ['GET', '/settings', 'SettingsController@index', ['auth', 'admin']],
    ['POST', '/settings', 'SettingsController@update', ['auth', 'admin']],
    ['GET', '/developer/api-keys', 'ApiKeyController@index', ['auth']],
    ['POST', '/developer/api-keys', 'ApiKeyController@store', ['auth']],
    ['POST', '/developer/api-keys/{id}/delete', 'ApiKeyController@destroy', ['auth']],

    ['GET', '/r/{token}', 'RedirectController@handle', []],
    ['GET', '/protected/{token}', 'RedirectController@passwordGate', []],
    ['POST', '/protected/{token}', 'RedirectController@unlock', []],
    ['GET', '/verify/{token}', 'VerificationController@show', []],

    ['POST', '/api/generate', 'ApiController@generate', []],
    ['GET', '/api/stats/{id}', 'ApiController@stats', []],
    ['POST', '/api/scan/{token}', 'ApiController@scan', []],
];
