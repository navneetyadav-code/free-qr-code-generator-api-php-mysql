<section class="panel">
    <div class="panel-head split">
        <div>
            <p class="eyebrow">Library</p>
            <h3>All QR codes</h3>
        </div>
        <div class="topbar-actions">
            <button class="btn btn-secondary" type="submit" form="qr-export-form">Export ZIP</button>
            <a class="btn btn-primary" href="<?= e(app_url('qr-codes/create')) ?>">New QR code</a>
        </div>
    </div>

    <form class="toolbar-grid" method="GET" action="<?= e(app_url('qr-codes')) ?>">
        <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
        <input type="hidden" name="direction" value="<?= e($filters['direction']) ?>">
        <input type="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Search by name, token, or destination">
        <select name="type">
                <option value="">All modes</option>
                <option value="static" <?= $filters['type'] === 'static' ? 'selected' : '' ?>>Static</option>
                <option value="dynamic" <?= $filters['type'] === 'dynamic' ? 'selected' : '' ?>>Dynamic</option>
        </select>
        <select name="qr_type">
                <option value="">All payload types</option>
                <?php foreach (['url', 'text', 'wifi', 'vcard', 'email', 'sms'] as $type): ?>
                    <option value="<?= e($type) ?>" <?= $filters['qr_type'] === $type ? 'selected' : '' ?>><?= e(strtoupper($type)) ?></option>
                <?php endforeach; ?>
        </select>
        <select name="status">
                <option value="">Any status</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="expired" <?= $filters['status'] === 'expired' ? 'selected' : '' ?>>Expired</option>
        </select>
        <button class="btn btn-secondary" type="submit">Filter</button>
    </form>

    <form method="POST" action="<?= e(app_url('qr-codes/export-zip')) ?>" id="qr-export-form">
        <?= csrf_field() ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th><input type="checkbox" data-check-all></th>
                    <th><a href="<?= e(sort_url('name', $filters['sort'], $filters['direction'])) ?>">Name</a></th>
                    <th><a href="<?= e(sort_url('type', $filters['sort'], $filters['direction'])) ?>">Mode</a></th>
                    <th>Status</th>
                    <th>Payload</th>
                    <th>Owner</th>
                    <th><a href="<?= e(sort_url('created_at', $filters['sort'], $filters['direction'])) ?>">Created</a></th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($qrCodes as $qrCode): ?>
                    <tr>
                        <td><input type="checkbox" name="qr_ids[]" value="<?= e((string) $qrCode['id']) ?>" class="row-check"></td>
                        <td>
                            <strong><?= e($qrCode['name']) ?></strong>
                            <div class="table-subtext"><?= e(strtoupper($qrCode['qr_type'])) ?></div>
                        </td>
                        <td><span class="<?= e(badge_class($qrCode['type'])) ?>"><?= e(ucfirst($qrCode['type'])) ?></span></td>
                        <td>
                            <?php $status = status_label($qrCode); ?>
                            <span class="<?= e(badge_class($status)) ?>"><?= e(ucfirst($status)) ?></span>
                        </td>
                        <td class="truncate-cell"><?= e($qrCode['type'] === 'dynamic' ? $qrCode['short_url'] : $qrCode['payload']) ?></td>
                        <td><?= e($qrCode['owner_name']) ?></td>
                        <td><?= e(date('M d, Y', strtotime($qrCode['created_at']))) ?></td>
                        <td class="actions-cell">
                            <details class="action-menu">
                                <summary class="btn btn-secondary btn-sm">Actions</summary>
                                <div class="action-menu-list">
                                    <a href="<?= e(app_url('qr-codes/' . $qrCode['id'])) ?>">View</a>
                                    <a href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/edit')) ?>">Edit</a>
                                    <a href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/download/png')) ?>">Download PNG</a>
                                    <a href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/download/pdf')) ?>">Download PDF</a>
                                </div>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$qrCodes): ?>
                    <tr>
                        <td colspan="8" class="empty-cell">No QR codes match your current filters.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>

    <?php require base_path('views/partials/pagination.php'); ?>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Bulk generation</p>
            <h3>Import QR codes from CSV</h3>
        </div>
    </div>
    <form method="POST" action="<?= e(app_url('qr-codes/bulk-upload')) ?>" enctype="multipart/form-data" class="inline-form">
        <?= csrf_field() ?>
        <input type="file" name="csv_file" accept=".csv" required>
        <button class="btn btn-primary" type="submit">Upload CSV</button>
    </form>
    <p class="helper-text">Expected columns: <code>name,type,qr_type,url,destination_url,text,foreground_color,background_color,size,margin,custom_domain</code></p>
</section>
