<?php $meta = qr_meta($qrCode['meta_data']); ?>
<section class="panel-grid detail-grid">
    <article class="panel qr-preview-card">
        <div class="panel-head">
            <div>
                <p class="eyebrow">QR Preview</p>
                <h3><?= e($qrCode['name']) ?></h3>
            </div>
            <span class="<?= e(badge_class($qrCode['type'])) ?>"><?= e(ucfirst($qrCode['type'])) ?></span>
        </div>
        <img class="qr-preview-image" src="<?= e(app_url($qrCode['png_path'])) ?>" alt="<?= e($qrCode['name']) ?>">
        <div class="preview-actions">
            <a class="btn btn-primary" href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/download/png')) ?>">PNG</a>
            <a class="btn btn-secondary" href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/download/svg')) ?>">SVG</a>
            <a class="btn btn-secondary" href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/download/pdf')) ?>">PDF</a>
        </div>
    </article>

    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Configuration</p>
                <h3>Campaign details</h3>
            </div>
            <a class="btn btn-secondary" href="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/edit')) ?>">Edit</a>
        </div>
        <dl class="detail-list">
            <div><dt>Payload type</dt><dd><?= e(strtoupper($qrCode['qr_type'])) ?></dd></div>
            <div><dt>Owner</dt><dd><?= e($qrCode['owner_name']) ?></dd></div>
            <div><dt>Created</dt><dd><?= e($qrCode['created_at']) ?></dd></div>
            <div><dt>Last scanned</dt><dd><?= e($qrCode['last_scanned_at'] ?: 'Not scanned yet') ?></dd></div>
            <div><dt>Size</dt><dd><?= e((string) $qrCode['size']) ?>px</dd></div>
            <div><dt>Margin</dt><dd><?= e((string) $qrCode['margin']) ?>px</dd></div>
            <div><dt>Foreground</dt><dd><?= e($qrCode['foreground_color']) ?></dd></div>
            <div><dt>Background</dt><dd><?= e($qrCode['background_color']) ?></dd></div>
            <div><dt>Status</dt><dd><span class="<?= e(badge_class(status_label($qrCode))) ?>"><?= e(ucfirst(status_label($qrCode))) ?></span></dd></div>
            <?php if ($qrCode['type'] === 'dynamic'): ?>
                <div><dt>Short URL</dt><dd><button class="copy-link" type="button" data-copy-text="<?= e($qrCode['short_url']) ?>"><?= e($qrCode['short_url']) ?></button></dd></div>
                <div><dt>Destination</dt><dd class="break-word"><?= e($qrCode['destination_url']) ?></dd></div>
            <?php else: ?>
                <div><dt>Encoded payload</dt><dd class="break-word"><?= e($qrCode['payload']) ?></dd></div>
            <?php endif; ?>
            <?php if ($verificationUrl): ?>
                <div><dt>Verification URL</dt><dd><button class="copy-link" type="button" data-copy-text="<?= e($verificationUrl) ?>"><?= e($verificationUrl) ?></button></dd></div>
            <?php endif; ?>
            <?php if ($qrCode['expires_at']): ?>
                <div><dt>Expires at</dt><dd><?= e($qrCode['expires_at']) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($meta)): ?>
                <div class="full-width"><dt>Stored meta</dt><dd><pre class="code-block"><?= e(json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre></dd></div>
            <?php endif; ?>
        </dl>
        <div class="danger-zone">
            <form method="POST" action="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/duplicate')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-secondary" type="submit">Duplicate</button>
            </form>
            <form method="POST" action="<?= e(app_url('qr-codes/' . $qrCode['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this QR code?');">
                <?= csrf_field() ?>
                <button class="btn btn-danger" type="submit">Delete</button>
            </form>
        </div>
    </article>
</section>

<section class="panel-grid analytics-grid">
    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Daily traffic</p>
                <h3>Last 14 days</h3>
            </div>
            <div class="topbar-actions compact-actions">
                <span class="badge badge-success"><?= e((string) $stats['total_scans']) ?> scans</span>
                <span class="badge badge-primary"><?= e((string) $stats['unique_scans']) ?> unique</span>
            </div>
        </div>
        <canvas
            class="chart-canvas"
            data-chart='<?= e(json_encode([
                'type' => 'line',
                'labels' => $stats['daily']['labels'],
                'datasets' => [[
                    'label' => 'Scans',
                    'data' => $stats['daily']['data'],
                    'borderColor' => '#0f766e',
                    'backgroundColor' => 'rgba(20, 184, 166, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ]],
            ], JSON_UNESCAPED_SLASHES)) ?>'
        ></canvas>
    </article>
    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Device mix</p>
                <h3>Scan breakdown</h3>
            </div>
        </div>
        <canvas
            class="chart-canvas doughnut"
            data-chart='<?= e(json_encode([
                'type' => 'doughnut',
                'labels' => array_map(fn ($row) => $row['device_type'], $stats['devices']),
                'datasets' => [[
                    'data' => array_map(fn ($row) => (int) $row['total'], $stats['devices']),
                    'backgroundColor' => ['#2563eb', '#14b8a6', '#f97316', '#8b5cf6'],
                ]],
            ], JSON_UNESCAPED_SLASHES)) ?>'
        ></canvas>
    </article>
</section>

<?php if ($qrCode['type'] === 'dynamic'): ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Weekly trend</p>
                <h3>Last 8 weeks</h3>
            </div>
        </div>
        <canvas
            class="chart-canvas"
            data-chart='<?= e(json_encode([
                'type' => 'bar',
                'labels' => $stats['weekly']['labels'],
                'datasets' => [[
                    'label' => 'Weekly scans',
                    'data' => $stats['weekly']['data'],
                    'backgroundColor' => '#1d4ed8',
                    'borderRadius' => 10,
                ]],
            ], JSON_UNESCAPED_SLASHES)) ?>'
        ></canvas>
    </section>
<?php endif; ?>
