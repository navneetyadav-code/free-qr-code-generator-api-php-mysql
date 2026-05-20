<?php $generatedKey = \App\Core\Session::get('generated_api_key'); ?>
<section class="panel">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Developer access</p>
            <h3>API keys</h3>
        </div>
    </div>

    <?php if ($generatedKey): ?>
        <div class="alert alert-success">
            <strong>Copy this API key now:</strong>
            <div class="generated-key-row">
                <code><?= e($generatedKey) ?></code>
                <button type="button" class="btn btn-secondary btn-sm" data-copy-text="<?= e($generatedKey) ?>">Copy</button>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('developer/api-keys')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <input type="text" name="name" placeholder="Key name (e.g. Reporting Script)" required>
        <button class="btn btn-primary" type="submit">Create API key</button>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Name</th>
                <th>Prefix</th>
                <th>Status</th>
                <th>Last used</th>
                <th>Created</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($keys as $key): ?>
                <tr>
                    <td><?= e($key['name']) ?></td>
                    <td><code><?= e($key['key_prefix']) ?>...</code></td>
                    <td><span class="<?= e(badge_class($key['is_active'] ? 'active' : 'inactive')) ?>"><?= $key['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td><?= e($key['last_used_at'] ?: 'Never') ?></td>
                    <td><?= e(date('M d, Y', strtotime($key['created_at']))) ?></td>
                    <td class="actions-cell">
                        <form method="POST" action="<?= e(app_url('developer/api-keys/' . $key['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this API key?');">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$keys): ?>
                <tr><td colspan="6" class="empty-cell">No API keys created yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
