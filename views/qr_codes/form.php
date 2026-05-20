<?php
$qrCode = $qrCode ?? null;
$meta = $qrCode ? qr_meta($qrCode['meta_data']) : [];
$formAction = $qrCode ? app_url('qr-codes/' . $qrCode['id'] . '/update') : app_url('qr-codes');
$existingLogoPath = $existingLogoPath ?? ($qrCode['logo_path'] ?? null);
$verificationEnabled = (bool) old('verification_enabled', $qrCode['verification_enabled'] ?? false);
$previewVerificationUrl = !empty($qrCode['verification_enabled']) && !empty($qrCode['verification_token'])
    ? app_url('verify/' . $qrCode['verification_token'])
    : 'Disabled';
?>
<form method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="stack-form qr-form" data-qr-form data-preview-endpoint="<?= e(app_url('api/generate')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="existing_logo_path" value="<?= e((string) $existingLogoPath) ?>">
    <div class="wizard-layout">
        <div class="wizard-main">
            <div class="wizard-progress">
                <button class="wizard-tab active" type="button" data-step-target="1"><span>1</span>Basic</button>
                <button class="wizard-tab" type="button" data-step-target="2"><span>2</span>Data</button>
                <button class="wizard-tab" type="button" data-step-target="3"><span>3</span>Design</button>
                <button class="wizard-tab" type="button" data-step-target="4"><span>4</span>Advanced</button>
            </div>

            <section class="panel wizard-step active" data-step="1">
                <div class="panel-head">
                    <div>
                        <p class="eyebrow">Step 1</p>
                        <h3>Basic information</h3>
                    </div>
                </div>
                <div class="form-grid">
                    <label>
                        <span>QR name</span>
                        <input class="<?= e(field_error_class('name')) ?>" type="text" name="name" value="<?= e((string) old('name', $qrCode['name'] ?? '')) ?>" required>
                        <?php if (error_for('name')): ?><small class="field-error"><?= e(error_for('name')) ?></small><?php endif; ?>
                    </label>
                    <label>
                        <span>Mode</span>
                        <?php $modeValue = (string) old('type', $qrCode['type'] ?? 'dynamic'); ?>
                        <select class="<?= e(field_error_class('type')) ?>" name="type" data-mode-select>
                            <option value="dynamic" <?= $modeValue === 'dynamic' ? 'selected' : '' ?>>Dynamic</option>
                            <option value="static" <?= $modeValue === 'static' ? 'selected' : '' ?>>Static</option>
                        </select>
                        <?php if (error_for('type')): ?><small class="field-error"><?= e(error_for('type')) ?></small><?php endif; ?>
                    </label>
                    <label>
                        <span>Payload type</span>
                        <?php $qrTypeValue = (string) old('qr_type', $qrCode['qr_type'] ?? 'url'); ?>
                        <select class="<?= e(field_error_class('qr_type')) ?>" name="qr_type" data-qr-type-select>
                            <?php foreach (['url' => 'URL', 'text' => 'Text', 'wifi' => 'WiFi', 'vcard' => 'vCard', 'email' => 'Email', 'sms' => 'SMS'] as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $qrTypeValue === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (error_for('qr_type')): ?><small class="field-error"><?= e(error_for('qr_type')) ?></small><?php endif; ?>
                    </label>
                    <label class="checkbox">
                        <input type="checkbox" name="is_active" value="1" <?= old('is_active', $qrCode['is_active'] ?? true) ? 'checked' : '' ?>>
                        <span>Enable immediately after save</span>
                    </label>
                </div>
            </section>

            <section class="panel wizard-step" data-step="2">
                <div class="panel-head">
                    <div>
                        <p class="eyebrow">Step 2</p>
                        <h3>QR data and destination</h3>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="helper-card full-width" data-dynamic-only>
                        Dynamic QR codes point to a short tracking URL and can be edited later without changing the printed code.
                    </div>
                    <label data-dynamic-only>
                        <span>Destination URL</span>
                        <input class="<?= e(field_error_class('destination_url')) ?>" type="url" name="destination_url" value="<?= e((string) old('destination_url', $qrCode['destination_url'] ?? '')) ?>" placeholder="https://example.com">
                        <?php if (error_for('destination_url')): ?><small class="field-error"><?= e(error_for('destination_url')) ?></small><?php endif; ?>
                    </label>
                    <label data-static-type="url">
                        <span>URL to encode</span>
                        <input class="<?= e(field_error_class('url')) ?>" type="url" name="url" value="<?= e((string) old('url', $meta['url'] ?? '')) ?>" placeholder="https://example.com">
                        <?php if (error_for('url')): ?><small class="field-error"><?= e(error_for('url')) ?></small><?php endif; ?>
                    </label>
                    <label data-static-type="text">
                        <span>Text content</span>
                        <textarea name="text" rows="4"><?= e((string) old('text', $meta['text'] ?? '')) ?></textarea>
                    </label>
                </div>

                <div class="stack-form" data-static-type="wifi">
                    <div class="form-grid">
                        <label><span>SSID</span><input type="text" name="wifi_ssid" value="<?= e((string) old('wifi_ssid', $meta['ssid'] ?? '')) ?>"></label>
                        <label><span>Password</span><input type="text" name="wifi_password" value="<?= e((string) old('wifi_password', $meta['password'] ?? '')) ?>"></label>
                        <label>
                            <span>Encryption</span>
                            <?php $wifiEncryption = (string) old('wifi_encryption', $meta['encryption'] ?? 'WPA'); ?>
                            <select name="wifi_encryption">
                                <?php foreach (['WPA', 'WEP', 'nopass'] as $wifiType): ?>
                                    <option value="<?= e($wifiType) ?>" <?= $wifiEncryption === $wifiType ? 'selected' : '' ?>><?= e($wifiType) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="checkbox"><input type="checkbox" name="wifi_hidden" value="1" <?= old('wifi_hidden', $meta['hidden'] ?? false) ? 'checked' : '' ?>><span>Hidden network</span></label>
                    </div>
                </div>

                <div class="stack-form" data-static-type="vcard">
                    <div class="form-grid">
                        <label><span>First name</span><input type="text" name="first_name" value="<?= e((string) old('first_name', $meta['first_name'] ?? '')) ?>"></label>
                        <label><span>Last name</span><input type="text" name="last_name" value="<?= e((string) old('last_name', $meta['last_name'] ?? '')) ?>"></label>
                        <label><span>Organization</span><input type="text" name="organization" value="<?= e((string) old('organization', $meta['organization'] ?? '')) ?>"></label>
                        <label><span>Job title</span><input type="text" name="job_title" value="<?= e((string) old('job_title', $meta['job_title'] ?? '')) ?>"></label>
                        <label><span>Phone</span><input type="text" name="phone" value="<?= e((string) old('phone', $meta['phone'] ?? '')) ?>"></label>
                        <label><span>Email</span><input type="email" name="contact_email" value="<?= e((string) old('contact_email', $meta['email'] ?? '')) ?>"></label>
                        <label><span>Website</span><input type="url" name="website" value="<?= e((string) old('website', $meta['website'] ?? '')) ?>"></label>
                        <label class="full-width"><span>Address</span><textarea name="address" rows="3"><?= e((string) old('address', $meta['address'] ?? '')) ?></textarea></label>
                    </div>
                </div>

                <div class="stack-form" data-static-type="email">
                    <div class="form-grid">
                        <label><span>Recipient email</span><input type="email" name="email_to" value="<?= e((string) old('email_to', $meta['email'] ?? '')) ?>"></label>
                        <label><span>Subject</span><input type="text" name="email_subject" value="<?= e((string) old('email_subject', $meta['subject'] ?? '')) ?>"></label>
                        <label class="full-width"><span>Body</span><textarea name="email_body" rows="4"><?= e((string) old('email_body', $meta['body'] ?? '')) ?></textarea></label>
                    </div>
                </div>

                <div class="stack-form" data-static-type="sms">
                    <div class="form-grid">
                        <label><span>Phone number</span><input type="text" name="sms_phone" value="<?= e((string) old('sms_phone', $meta['phone'] ?? '')) ?>"></label>
                        <label class="full-width"><span>Message</span><textarea name="sms_message" rows="4"><?= e((string) old('sms_message', $meta['message'] ?? '')) ?></textarea></label>
                    </div>
                </div>
            </section>

            <section class="panel wizard-step" data-step="3">
                <div class="panel-head">
                    <div>
                        <p class="eyebrow">Step 3</p>
                        <h3>Design and branding</h3>
                    </div>
                </div>
                <div class="form-grid">
                    <label><span>Foreground color</span><input type="color" name="foreground_color" value="<?= e((string) old('foreground_color', $qrCode['foreground_color'] ?? '#111827')) ?>"></label>
                    <label><span>Background color</span><input type="color" name="background_color" value="<?= e((string) old('background_color', $qrCode['background_color'] ?? '#ffffff')) ?>"></label>
                    <label><span>Size (px)</span><input type="number" name="size" min="180" max="1024" value="<?= e((string) old('size', $qrCode['size'] ?? 320)) ?>"></label>
                    <label><span>Margin</span><input type="number" name="margin" min="0" max="30" value="<?= e((string) old('margin', $qrCode['margin'] ?? 10)) ?>"></label>
                    <label class="full-width">
                        <span>Logo upload</span>
                        <input type="file" name="logo" accept=".png,.jpg,.jpeg,.svg">
                        <?php if (!empty($qrCode['logo_path'])): ?>
                            <div class="inline-check">
                                <img src="<?= e(app_url($qrCode['logo_path'])) ?>" class="mini-logo" alt="Current logo">
                                <label class="checkbox"><input type="checkbox" name="remove_logo" value="1"> <span>Remove current logo</span></label>
                            </div>
                        <?php endif; ?>
                    </label>
                </div>
            </section>

            <section class="panel wizard-step" data-step="4">
                <div class="panel-head">
                    <div>
                        <p class="eyebrow">Step 4</p>
                        <h3>Advanced settings</h3>
                    </div>
                </div>
                <div class="form-grid">
                    <label data-dynamic-only>
                        <span>Custom domain</span>
                        <input type="text" name="custom_domain" value="<?= e((string) old('custom_domain', $qrCode['custom_domain'] ?? '')) ?>" placeholder="https://go.example.com">
                    </label>
                    <label data-dynamic-only>
                        <span>Password protection</span>
                        <input type="text" name="access_password" placeholder="<?= $qrCode && !empty($qrCode['password_hash']) ? 'Leave blank to keep existing password' : 'Optional' ?>">
                    </label>
                    <?php if ($qrCode && !empty($qrCode['password_hash'])): ?>
                        <label class="checkbox" data-dynamic-only>
                            <input type="checkbox" name="remove_access_password" value="1">
                            <span>Remove current access password</span>
                        </label>
                    <?php endif; ?>
                    <label>
                        <span>Expiration date</span>
                        <input type="datetime-local" name="expires_at" value="<?= e((string) old('expires_at', !empty($qrCode['expires_at']) ? date('Y-m-d\TH:i', strtotime($qrCode['expires_at'])) : '')) ?>">
                    </label>
                    <label data-dynamic-only>
                        <span>Notification email</span>
                        <input type="email" name="scan_notify_email" value="<?= e((string) old('scan_notify_email', $qrCode['scan_notify_email'] ?? '')) ?>" placeholder="ops@example.com">
                    </label>
                    <label class="checkbox">
                        <input type="checkbox" name="scan_notify_enabled" value="1" <?= old('scan_notify_enabled', $qrCode['scan_notify_enabled'] ?? false) ? 'checked' : '' ?>>
                        <span>Email me when this QR is scanned</span>
                    </label>
                    <label class="checkbox">
                        <input type="checkbox" name="verification_enabled" value="1" <?= $verificationEnabled ? 'checked' : '' ?>>
                        <span>Generate verification QR page</span>
                    </label>
                </div>
            </section>

            <div class="wizard-actions">
                <button class="btn btn-secondary" type="button" data-step-prev>Back</button>
                <div class="wizard-actions-right">
                    <a class="btn btn-secondary" href="<?= e(app_url('qr-codes')) ?>">Cancel</a>
                    <button class="btn btn-secondary" type="button" data-step-next>Next</button>
                    <button class="btn btn-primary" type="submit"><?= $qrCode ? 'Save changes' : 'Create QR code' ?></button>
                </div>
            </div>
        </div>

        <aside class="preview-panel panel">
            <div class="panel-head">
                <div>
                    <p class="eyebrow">Live preview</p>
                    <h3>QR preview</h3>
                </div>
                <span class="badge badge-primary" data-preview-mode><?= e(ucfirst((string) old('type', $qrCode['type'] ?? 'dynamic'))) ?></span>
            </div>
            <div class="preview-image-wrap">
                <img
                    src="<?= e($qrCode ? app_url($qrCode['png_path']) : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22320%22 height=%22320%22 viewBox=%220 0 320 320%22%3E%3Crect width=%22320%22 height=%22320%22 rx=%2224%22 fill=%22%23f8fafc%22/%3E%3Cpath d=%22M72 72h48v48H72zm0 128h48v48H72zm128-128h48v48h-48zm-96 32h16v16h-16zm32 0h16v16h-16zm32 0h16v16h-16zm32 32h16v16h-16zm-96 32h16v16h-16zm64 0h16v16h-16zm32 0h16v16h-16zm-64 32h16v16h-16zm32 0h48v48h-48z%22 fill=%22%23111827%22/%3E%3C/svg%3E') ?>"
                    alt="QR preview"
                    class="qr-preview-image"
                    data-preview-image
                >
            </div>
            <dl class="preview-meta">
                <div>
                    <dt>Short URL</dt>
                    <dd data-preview-short><?= e($qrCode['short_url'] ?? 'Will appear for dynamic QR codes') ?></dd>
                </div>
                <div>
                    <dt>Destination</dt>
                    <dd data-preview-destination><?= e($qrCode['destination_url'] ?? $meta['url'] ?? 'Waiting for input') ?></dd>
                </div>
                <div>
                    <dt>Verification</dt>
                    <dd data-preview-verification><?= e($previewVerificationUrl) ?></dd>
                </div>
            </dl>
            <p class="helper-text">Preview updates automatically while you work. Uploaded logos appear after save.</p>
        </aside>
    </div>
</form>
