<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Setting;

final class SettingsController extends Controller
{
    public function index(): void
    {
        $this->view('admin/settings', [
            'pageTitle' => 'Settings',
            'settings' => (new Setting())->allAssoc(),
        ]);
    }

    public function update(): void
    {
        (new Setting())->upsertMany([
            'saas_brand_name' => (string) $this->request->input('saas_brand_name', config('app.name')),
            'default_custom_domain' => (string) $this->request->input('default_custom_domain', ''),
            'footer_text' => (string) $this->request->input('footer_text', ''),
            'allow_public_registration' => $this->request->input('allow_public_registration') ? '1' : '0',
        ]);

        $this->redirect('/settings', 'success', 'Settings saved successfully.');
    }
}
