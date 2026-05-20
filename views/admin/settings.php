<section class="panel">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Workspace settings</p>
            <h3>Global preferences</h3>
        </div>
    </div>
    <form method="POST" action="<?= e(app_url('settings')) ?>" class="stack-form">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label><span>Brand name</span><input type="text" name="saas_brand_name" value="<?= e((string) ($settings['saas_brand_name'] ?? config('app.name'))) ?>"></label>
            <label><span>Default custom domain</span><input type="text" name="default_custom_domain" value="<?= e((string) ($settings['default_custom_domain'] ?? '')) ?>" placeholder="https://go.example.com"></label>
            <label class="full-width"><span>Footer text</span><textarea name="footer_text" rows="4"><?= e((string) ($settings['footer_text'] ?? '')) ?></textarea></label>
            <label class="checkbox">
                <input type="checkbox" name="allow_public_registration" value="1" <?= !empty($settings['allow_public_registration']) ? 'checked' : '' ?>>
                <span>Allow public registration</span>
            </label>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save settings</button>
        </div>
    </form>
</section>
