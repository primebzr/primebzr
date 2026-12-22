<?php
/* Refer & earn: every account gets a link; a referred account's first payment earns free days. */
require __DIR__ . '/db.php';
require_login();
include __DIR__ . '/header.php';

$uid = current_user_id();
$on = setting('referral_enabled') === '1';
$days = max(1, (int) setting('referral_days'));
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Refer & earn', 'Invite other panel companies. When one of them upgrades, you get free Pro days.'); ?>
        <?php if (!$on): ?>
            <div class="card"><div class="card-body text-muted">The referral programme is paused right now.</div></div>
        <?php else:
            $link = referral_link($uid);
            $rows = db_rows('SELECT r.status, r.reward_days, r.created_at, r.rewarded_at, u.name, u.email FROM referrals r JOIN loginadmin u ON u.id = r.referred_id WHERE r.referrer_id = ? ORDER BY r.id DESC', 'i', [$uid]);
            $joined = count($rows);
            $paid = count(array_filter($rows, function ($r) { return $r['status'] === 'rewarded'; }));
            $earned = array_sum(array_column($rows, 'reward_days'));
            $msg = 'I use ' . setting('site_name') . ' to run survey projects, vendors and redirects in one place. Start free with my link: ' . $link;
            $mask = function ($email) {
                $p = explode('@', (string) $email);
                return mb_substr($p[0], 0, 2) . str_repeat('•', max(1, min(6, mb_strlen($p[0]) - 2))) . '@' . ($p[1] ?? '');
            };
        ?>
        <div class="pb-ref-hero">
            <div class="pb-ref-copy">
                <span class="pb-ref-badge"><i class="ri-gift-2-line"></i> Refer &amp; earn</span>
                <h3>Give <?= e(setting('site_name')) ?>, get <?= $days ?> days of Pro free</h3>
                <p>Share your link. When someone signs up with it and makes their first payment, we add <b><?= $days ?> days</b> to your plan (Pro, or more days on the paid plan you have). No limit on how many friends you invite.</p>
                <div class="pb-cl-link pb-ref-link">
                    <input type="text" class="form-control font-monospace" value="<?= e($link) ?>" readonly onclick="this.select()" aria-label="Your referral link">
                    <button type="button" class="btn btn-warning fw-semibold" id="pbRefCopy"><i class="ri-file-copy-line"></i> Copy</button>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a class="btn btn-success btn-sm" href="https://wa.me/?text=<?= e(rawurlencode($msg)) ?>" target="_blank" rel="noopener" data-no-pjax><i class="ri-whatsapp-line"></i> WhatsApp</a>
                    <a class="btn btn-light btn-sm" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(rawurlencode($link)) ?>" target="_blank" rel="noopener" data-no-pjax><i class="ri-linkedin-box-line"></i> LinkedIn</a>
                    <a class="btn btn-light btn-sm" href="mailto:?subject=<?= e(rawurlencode('Try ' . setting('site_name'))) ?>&amp;body=<?= e(rawurlencode($msg)) ?>" data-no-pjax><i class="ri-mail-line"></i> E-mail</a>
                </div>
            </div>
            <div class="pb-ref-steps">
                <div><span>1</span><b>Share your link</b><small>WhatsApp groups, LinkedIn, vendors and clients.</small></div>
                <div><span>2</span><b>They start free</b><small>They get the free plan and the Pro trial.</small></div>
                <div><span>3</span><b>They upgrade, you earn</b><small><?= $days ?> days added to your plan, automatically.</small></div>
            </div>
        </div>

        <div class="row g-3 pb-kpi-row">
            <div class="col-4"><?php ui_kpi('Joined', $joined, 'ri-user-add-line', 'primary'); ?></div>
            <div class="col-4"><?php ui_kpi('Upgraded', $paid, 'ri-vip-crown-2-line', 'success'); ?></div>
            <div class="col-4"><?php ui_kpi('Days earned', $earned, 'ri-calendar-check-line', 'warning'); ?></div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">Your invites</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                <table class="table align-middle mb-0 pb-table pb-table-cards">
                    <thead class="table-light"><tr><th>Who</th><th>Joined</th><th>Status</th><th>Reward</th></tr></thead>
                    <tbody>
                    <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-5"><i class="ri-gift-line fs-1 d-block mb-2"></i>No one has joined with your link yet. Share it above.</td></tr><?php endif; ?>
                    <?php foreach ($rows as $r): $done = $r['status'] === 'rewarded'; ?>
                        <tr>
                            <td data-label="" class="fw-semibold"><?= e(strtok((string) $r['name'], ' ') ?: 'New user') ?><div class="small text-muted"><?= e($mask($r['email'])) ?></div></td>
                            <td data-label="Joined"><?= e(fmt_date((int) $r['created_at'])) ?></td>
                            <td data-label="Status"><span class="badge bg-<?= $done ? 'success' : 'secondary' ?>-subtle text-<?= $done ? 'success' : 'secondary' ?>"><?= $done ? 'Upgraded' : 'On free / trial' ?></span></td>
                            <td data-label="Reward"><?= $done ? '+' . (int) $r['reward_days'] . ' days' : '<span class="text-muted">When they upgrade</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <script>
        (function () {
            var b = document.getElementById('pbRefCopy');
            if (!b) { return; }
            b.addEventListener('click', function () {
                var i = b.parentNode.querySelector('input');
                (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(function () { i.select(); document.execCommand('copy'); });
                b.innerHTML = '<i class="ri-check-line"></i> Copied'; setTimeout(function () { b.innerHTML = '<i class="ri-file-copy-line"></i> Copy'; }, 1600);
            });
        })();
        </script>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
