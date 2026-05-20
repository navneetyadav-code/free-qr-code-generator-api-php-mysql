<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\ApiKey;

final class ApiKeyController extends Controller
{
    public function index(): void
    {
        $this->view('developer/api_keys', [
            'pageTitle' => 'API Keys',
            'keys' => (new ApiKey())->forUser((int) Auth::id()),
        ]);
    }

    public function store(): void
    {
        $name = trim((string) $this->request->input('name', ''));

        if ($name === '') {
            $this->redirect('/developer/api-keys', 'error', 'Please provide a name for the API key.');
        }

        $key = (new ApiKey())->createKey((int) Auth::id(), $name);
        Session::flash('generated_api_key', $key['plain']);
        $this->redirect('/developer/api-keys', 'success', 'API key created. Copy it now because it will not be shown again.');
    }

    public function destroy(string $id): void
    {
        (new ApiKey())->revoke((int) $id, (int) Auth::id());
        $this->redirect('/developer/api-keys', 'success', 'API key removed.');
    }
}
