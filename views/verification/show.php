<div class="verification-shell">
    <div class="verification-card">
        <p class="eyebrow">Verification</p>
        <h2><?= e($qrCode['name']) ?></h2>
        <p>This record is published and available for verification.</p>

        <dl class="detail-list single-column">
            <div><dt>Status</dt><dd><span class="<?= e(badge_class(status_label($qrCode))) ?>"><?= e(ucfirst(status_label($qrCode))) ?></span></dd></div>
            <div><dt>Payload type</dt><dd><?= e(strtoupper($qrCode['qr_type'])) ?></dd></div>
            <div><dt>Owner</dt><dd><?= e($qrCode['owner_name']) ?></dd></div>
            <div><dt>Created</dt><dd><?= e($qrCode['created_at']) ?></dd></div>
            <?php if (!empty($meta['destination_url'])): ?>
                <div><dt>Destination</dt><dd class="break-word"><?= e($meta['destination_url']) ?></dd></div>
            <?php elseif (!empty($qrCode['destination_url'])): ?>
                <div><dt>Destination</dt><dd class="break-word"><?= e($qrCode['destination_url']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </div>
</div>
