<?php
/** @var array<int, array<string, mixed>> $pendingUsers */
$pendingUsers = $pendingUsers ?? [];
?>
<div class="page-head">
    <div class="page-head__text">
        <p class="eyebrow">Administrator</p>
        <h1>Staff accounts</h1>
        <p>Review new registrations. Only approved accounts can sign in and change the inventory.</p>
    </div>
</div>

<section class="inventory-panel" aria-labelledby="pending-heading">
    <h2 class="sr-only" id="pending-heading">Accounts waiting for approval</h2>

    <?php if ($pendingUsers === []): ?>
        <div class="empty-state">
            <span class="empty-state__icon" aria-hidden="true"><?= icon('check') ?></span>
            <h2>No accounts waiting for approval</h2>
            <p>New staff registrations will appear here for you to review.</p>
        </div>
    <?php else: ?>
        <div class="results-meta">
            <p>
                <strong><?= e((string) count($pendingUsers)) ?></strong>
                <?= count($pendingUsers) === 1 ? 'account is' : 'accounts are' ?>
                waiting for approval.
            </p>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">Staff accounts waiting for administrator approval</caption>
                <thead>
                    <tr>
                        <th scope="col">Account</th>
                        <th scope="col">Requested</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingUsers as $account): ?>
                        <tr>
                            <td data-label="Account">
                                <div class="medicine-cell">
                                    <span class="medicine-cell__avatar" aria-hidden="true"><?= e(initials((string) $account['username'])) ?></span>
                                    <span class="medicine-cell__text">
                                        <strong><?= e($account['username']) ?></strong>
                                        <span>Staff access requested</span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="Requested"><?= e(format_datetime((string) ($account['created_at'] ?? ''))) ?></td>
                            <td data-label="Actions">
                                <div class="row-actions">
                                    <form class="inline-form" method="post" action="<?= e(url('users.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id" value="<?= e((string) (int) $account['id']) ?>">
                                        <button class="btn btn--primary btn--sm" type="submit">
                                            <?= icon('check') ?><span>Approve</span>
                                        </button>
                                    </form>
                                    <form class="inline-form" method="post" action="<?= e(url('users.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="id" value="<?= e((string) (int) $account['id']) ?>">
                                        <button class="btn btn--danger-ghost btn--sm" type="submit">
                                            <?= icon('x') ?><span>Reject</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
