<?php $counts = $dashboard['counts']; ?>
<section class="hero-panel">
    <div class="hero-panel-copy">
        <h3>Everything important is visible at a glance.</h3>
        <p>Create new QR codes, review traffic, and jump into analytics without digging through the app.</p>
    </div>
    <div class="hero-panel-actions">
        <a class="btn btn-primary" href="<?= e(app_url('qr-codes/create')) ?>">Create QR</a>
        <a class="btn btn-secondary" href="<?= e(app_url('analytics')) ?>">View analytics</a>
    </div>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <span>Total QR codes</span>
        <strong><?= e((string) $counts['total_qr_codes']) ?></strong>
        <p>All codes saved in your workspace.</p>
    </article>
    <article class="stat-card accent-green">
        <span>Active campaigns</span>
        <strong><?= e((string) $counts['active_qr_codes']) ?></strong>
        <p>Enabled and not expired.</p>
    </article>
    <article class="stat-card accent-blue">
        <span>Total scans</span>
        <strong><?= e((string) $counts['total_scans']) ?></strong>
        <p>All recorded redirect traffic.</p>
    </article>
    <article class="stat-card accent-warm">
        <span>Unique scans</span>
        <strong><?= e((string) $counts['unique_scans']) ?></strong>
        <p>Unique visitor/device combinations.</p>
    </article>
</section>

<section class="panel-grid">
    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Scans</p>
                <h3>14-day performance</h3>
            </div>
            <a class="text-link" href="<?= e(app_url('analytics')) ?>">Open analytics</a>
        </div>
        <canvas
            class="chart-canvas"
            data-chart='<?= e(json_encode([
                'type' => 'line',
                'labels' => $dashboard['timeline']['labels'],
                'datasets' => [[
                    'label' => 'Scans',
                    'data' => $dashboard['timeline']['data'],
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.16)',
                    'fill' => true,
                    'tension' => 0.35,
                ]],
            ], JSON_UNESCAPED_SLASHES)) ?>'
        ></canvas>
    </article>

    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Quick summary</p>
                <h3>What is happening now</h3>
            </div>
        </div>
        <div class="metric-stack">
            <div class="metric-row">
                <div>
                    <strong><?= e((string) $counts['dynamic_qr_codes']) ?></strong>
                    <p>Dynamic QR codes</p>
                </div>
                <div>
                    <strong><?= e((string) $counts['static_qr_codes']) ?></strong>
                    <p>Static QR codes</p>
                </div>
            </div>
            <div class="metric-row">
                <div>
                    <strong><?= e((string) $counts['expired_qr_codes']) ?></strong>
                    <p>Expired campaigns</p>
                </div>
                <div>
                    <strong><?= e((string) count($dashboard['recent_scans'])) ?></strong>
                    <p>Recent scan entries</p>
                </div>
            </div>
            <div class="quick-actions-grid">
                <a class="quick-action" href="<?= e(app_url('qr-codes/create')) ?>">Create dynamic QR</a>
                <a class="quick-action" href="<?= e(app_url('qr-codes?type=static')) ?>">Browse static QR</a>
                <a class="quick-action" href="<?= e(app_url('qr-codes?status=expired')) ?>">Review expired codes</a>
                <a class="quick-action" href="<?= e(app_url('developer/api-keys')) ?>">Manage API keys</a>
            </div>
        </div>
    </article>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Recent activity</p>
            <h3>Latest scan traffic</h3>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>QR Code</th>
                <th>Device</th>
                <th>Browser</th>
                <th>IP</th>
                <th>Scanned At</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($dashboard['recent_scans'] as $scan): ?>
                <tr>
                    <td><?= e($scan['name']) ?></td>
                    <td><?= e($scan['device_type']) ?></td>
                    <td><?= e($scan['browser']) ?></td>
                    <td><?= e($scan['ip_address']) ?></td>
                    <td><?= e($scan['scanned_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$dashboard['recent_scans']): ?>
                <tr>
                    <td colspan="5" class="empty-cell">Scans will appear here once your dynamic QR codes start receiving traffic.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
