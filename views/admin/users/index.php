<section class="panel">
    <div class="panel-head split">
        <div>
            <p class="eyebrow">Access control</p>
            <h3>Manage users</h3>
        </div>
        <a class="btn btn-primary" href="<?= e(app_url('admin/users/create')) ?>">Add user</a>
    </div>

    <form class="inline-form" method="GET" action="<?= e(app_url('admin/users')) ?>">
        <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by name, email, or company">
        <button class="btn btn-secondary" type="submit">Search</button>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Company</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['name']) ?></td>
                    <td><?= e($user['email']) ?></td>
                    <td><span class="<?= e(badge_class($user['role'])) ?>"><?= e(ucfirst($user['role'])) ?></span></td>
                    <td><span class="<?= e(badge_class($user['is_active'] ? 'active' : 'inactive')) ?>"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td><?= e($user['company_name'] ?: '—') ?></td>
                    <td class="actions-cell">
                        <a class="btn btn-secondary btn-sm" href="<?= e(app_url('admin/users/' . $user['id'] . '/edit')) ?>">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr>
                    <td colspan="6" class="empty-cell">No users match your search.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php require base_path('views/partials/pagination.php'); ?>
</section>
