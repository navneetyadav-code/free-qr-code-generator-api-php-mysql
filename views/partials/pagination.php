<?php if (($pager['last_page'] ?? 1) > 1): ?>
    <nav class="pagination">
        <?php for ($page = 1; $page <= $pager['last_page']; $page++): ?>
            <?php
            $query = $_GET;
            $query['page'] = $page;
            $url = request_path() . '?' . http_build_query($query);
            ?>
            <a class="<?= $page === (int) $pager['page'] ? 'active' : '' ?>" href="<?= e(app_url(ltrim($url, '/'))) ?>">
                <?= e((string) $page) ?>
            </a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
