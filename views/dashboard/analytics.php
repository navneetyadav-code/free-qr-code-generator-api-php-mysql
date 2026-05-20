<?php $counts = $dashboard['counts']; ?>
<section class="stats-grid compact-stats">
    <article class="stat-card">
        <span>Total scans</span>
        <strong><?= e((string) $counts['total_scans']) ?></strong>
    </article>
    <article class="stat-card accent-blue">
        <span>Unique scans</span>
        <strong><?= e((string) $counts['unique_scans']) ?></strong>
    </article>
    <article class="stat-card accent-green">
        <span>Active campaigns</span>
        <strong><?= e((string) $counts['active_qr_codes']) ?></strong>
    </article>
    <article class="stat-card accent-warm">
        <span>Expired</span>
        <strong><?= e((string) $counts['expired_qr_codes']) ?></strong>
    </article>
</section>

<section class="panel-grid analytics-grid">
    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Trend</p>
                <h3>Daily scans</h3>
            </div>
            <span class="badge badge-success"><?= e((string) $counts['total_scans']) ?> total</span>
        </div>
        <canvas
            class="chart-canvas"
            data-chart='<?= e(json_encode([
                'type' => 'bar',
                'labels' => $dashboard['timeline']['labels'],
                'datasets' => [[
                    'label' => 'Scans',
                    'data' => $dashboard['timeline']['data'],
                    'backgroundColor' => '#0f766e',
                    'borderRadius' => 10,
                ]],
            ], JSON_UNESCAPED_SLASHES)) ?>'
        ></canvas>
    </article>

    <article class="panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">Mix</p>
                <h3>Campaign balance</h3>
            </div>
        </div>
        <canvas
            class="chart-canvas doughnut"
            data-chart='<?= e(json_encode([
                'type' => 'doughnut',
                'labels' => ['Dynamic', 'Static', 'Expired'],
                'datasets' => [[
                    'data' => [
                        $counts['dynamic_qr_codes'],
                        $counts['static_qr_codes'],
                        $counts['expired_qr_codes'],
                    ],
                    'backgroundColor' => ['#2563eb', '#14b8a6', '#f97316'],
                ]],
            ], JSON_UNESCAPED_SLASHES)) ?>'
        ></canvas>
    </article>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Top QR codes</p>
            <h3>Most scanned campaigns</h3>
        </div>
    </div>
    <div class="metric-stack">
        <?php foreach ($dashboard['top_qr_codes'] as $item): ?>
            <div class="metric-row">
                <div>
                    <strong><?= e($item['name']) ?></strong>
                    <p><?= e((string) $item['scan_total']) ?> recorded scans</p>
                </div>
                <a class="btn btn-secondary" href="<?= e(app_url('qr-codes/' . $item['id'])) ?>">Open</a>
            </div>
        <?php endforeach; ?>
        <?php if (!$dashboard['top_qr_codes']): ?>
            <p class="muted">No QR scan data has been recorded yet.</p>
        <?php endif; ?>
    </div>
</section>
