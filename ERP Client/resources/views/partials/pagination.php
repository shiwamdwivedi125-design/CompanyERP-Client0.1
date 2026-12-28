<?php if (($paged['total_pages'] ?? 1) > 1): ?>
    <?php
    $q = $_GET;
    $cur = (int) $paged['page'];
    $tot = (int) $paged['total_pages'];
    ?>
    <div class="pagination-bar">
        <span>Showing <?= (int) $paged['from'] ?>–<?= (int) $paged['to'] ?> of <?= (int) $paged['total'] ?> records</span>
        <div class="page-btns">
            <?php for ($p = max(1, $cur - 2); $p <= min($tot, $cur + 2); $p++): ?>
                <?php $q['page'] = $p; ?>
                <a class="page-btn <?= $p === $cur ? 'active' : '' ?>" href="?<?= e(http_build_query($q)) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    </div>
<?php elseif (($paged['total'] ?? 0) > 0): ?>
    <div class="pagination-bar"><span>Showing <?= (int) $paged['total'] ?> record(s)</span></div>
<?php endif; ?>
