<?php
/** @var array<int, array{type: string, message: string}> $flashes */
$flashes = $flashes ?? [];
?>
<?php if ($flashes !== []): ?>
    <div class="alerts" aria-label="Notifications">
        <?php foreach ($flashes as $flash): ?>
            <?php
            $type = $flash['type'];
            $icons = ['success' => 'check', 'error' => 'alert', 'info' => 'info'];
            $iconName = $icons[$type] ?? 'info';
            ?>
            <div class="alert alert--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
                <span class="alert__icon" aria-hidden="true"><?= icon($iconName) ?></span>
                <p class="alert__text"><?= e($flash['message']) ?></p>
                <button type="button" class="alert__close" data-dismiss-alert aria-label="Dismiss notification">
                    <?= icon('x') ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
