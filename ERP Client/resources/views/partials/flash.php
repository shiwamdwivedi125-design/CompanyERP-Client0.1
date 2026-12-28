<?php foreach (['success', 'danger', 'warning', 'info'] as $type): ?>
    <?php if ($msg = flash($type)): ?>
        <div class="alert alert-<?= e($type) ?>">
            <span><?= e($msg) ?></span>
            <button type="button" class="alert-dismiss" style="background:none;border:0;font-size:16px;cursor:pointer;color:inherit;line-height:1;">&times;</button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
