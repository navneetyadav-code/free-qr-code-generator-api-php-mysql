<?php $isEdit = $user !== null; ?>
<section class="panel">
    <div class="panel-head">
        <div>
            <p class="eyebrow">User profile</p>
            <h3><?= $isEdit ? 'Edit user' : 'Create user' ?></h3>
        </div>
    </div>
    <form method="POST" action="<?= e($isEdit ? app_url('admin/users/' . $user['id'] . '/update') : app_url('admin/users')) ?>" class="stack-form">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label><span>Name</span><input type="text" name="name" value="<?= e((string) old('name', $user['name'] ?? '')) ?>" required></label>
            <label><span>Email</span><input type="email" name="email" value="<?= e((string) old('email', $user['email'] ?? '')) ?>" required></label>
            <label><span>Company</span><input type="text" name="company_name" value="<?= e((string) old('company_name', $user['company_name'] ?? '')) ?>"></label>
            <label><span>Timezone</span><input type="text" name="timezone" value="<?= e((string) old('timezone', $user['timezone'] ?? config('app.timezone'))) ?>"></label>
            <label><span>Role</span>
                <?php $roleValue = (string) old('role', $user['role'] ?? 'user'); ?>
                <select name="role">
                    <option value="user" <?= $roleValue === 'user' ? 'selected' : '' ?>>User</option>
                    <option value="admin" <?= $roleValue === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </label>
            <label><span>Password <?= $isEdit ? '(optional)' : '' ?></span><input type="password" name="password" <?= $isEdit ? '' : 'required' ?>></label>
            <label class="checkbox">
                <input type="checkbox" name="is_active" value="1" <?= old('is_active', $user['is_active'] ?? true) ? 'checked' : '' ?>>
                <span>Account active</span>
            </label>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= e(app_url('admin/users')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save user' : 'Create user' ?></button>
        </div>
    </form>
    <?php if ($isEdit): ?>
        <form method="POST" action="<?= e(app_url('admin/users/' . $user['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this user?');">
            <?= csrf_field() ?>
            <button class="btn btn-danger" type="submit">Delete user</button>
        </form>
    <?php endif; ?>
</section>
