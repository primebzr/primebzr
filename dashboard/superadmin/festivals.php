<?php
/* Super Admin: festival look on the website and dashboard, and festival offers on plan prices. */
require __DIR__ . '/../db.php';
require_admin();
$self = main_url() . '/dashboard/superadmin/festivals';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $oldCfg = pb_festival_cfg();
    $picDir = PB_ROOT . '/dashboard/storage';
    $picErr = '';
    $f = [];
    foreach (array_keys(pb_festival_list()) as $slug) {
        $row = (array) ($_POST['f'][$slug] ?? []);
        list($db, $da) = pb_festival_fit_days($row['b'] ?? 1, $row['a'] ?? 1);
        $f[$slug] = [
            'b' => $db,
            'a' => $da,
            'pct' => max(0, min(90, (int) ($row['pct'] ?? 0))),
            'txt' => trim(mb_substr((string) ($row['txt'] ?? ''), 0, 80)),
            'pic' => $oldCfg['f'][$slug]['pic'] ?? '',
        ];
        // Picture that moves in the top bar for this day (transparent PNG / WebP looks best).
        if (!empty($_POST['rm_pic'][$slug]) && $f[$slug]['pic'] !== '') {
            delete_stored_file($picDir, $f[$slug]['pic']);
            $f[$slug]['pic'] = '';
        }
        if (isset($_FILES['pic']['error'][$slug]) && $_FILES['pic']['error'][$slug] !== UPLOAD_ERR_NO_FILE) {
            $one = ['name' => $_FILES['pic']['name'][$slug], 'type' => $_FILES['pic']['type'][$slug], 'tmp_name' => $_FILES['pic']['tmp_name'][$slug],
                'error' => $_FILES['pic']['error'][$slug], 'size' => $_FILES['pic']['size'][$slug]];
            $err = '';
            $new = store_upload($one, $picDir, ['image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/jpeg' => 'jpg'], 1024 * 1024, $err);
            if ($new) {
                if ($f[$slug]['pic'] !== '') {
                    delete_stored_file($picDir, $f[$slug]['pic']);
                }
                $f[$slug]['pic'] = $new;
            } elseif ($err !== '') {
                $picErr = $err;
            }
        }
    }
    setting_save('festival_cfg', json_encode(['v' => 3, 'on' => !empty($_POST['on']) ? 1 : 0, 'f' => $f], JSON_UNESCAPED_UNICODE));
    // Dates of the festivals that move every year (shared with the festival mail).
    $dates = pb_festival_dates();
    foreach ((array) ($_POST['date'] ?? []) as $slug => $d) {
        if (isset(pb_festival_list()[$slug]) && pb_festival_list()[$slug][1] === '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d)) {
            $dates[$slug] = (string) $d;
        }
    }
    setting_save('festival_dates', json_encode($dates));
    log_activity('festival_settings');
    flash($picErr !== '' ? 'error' : 'success', 'Festival settings saved.' . ($picErr !== '' ? ' Picture not saved: ' . $picErr : ''));
    safe_redirect($self);
}

$cfg = pb_festival_cfg();
$now = pb_festival_current(false);
$themes = pb_festival_themes();
$rows = [];
foreach (pb_festival_list() as $slug => $fv) {
    $w = pb_festival_window($slug, $cfg);
    $rows[] = ['slug' => $slug, 'f' => $fv, 'w' => $w, 'date' => $fv[1] === '' ? (string) (pb_festival_dates()[$slug] ?? '') : ($w ? $w['date'] : '')];
}
usort($rows, function ($a, $b) {
    return strcmp($a['w'] ? $a['w']['from'] : '9999', $b['w'] ? $b['w']['from'] : '9999');
});
$today = date('Y-m-d');
include __DIR__ . '/../header.php';
?>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Festivals & offers', 'Around each festival the website and the dashboard get a greeting card, a cap on the logo, something flying by (Santa\'s sleigh, kites, balloons) and a few falling decorations. Add an offer and plan prices really drop for those days.'); ?>
        <form method="post" enctype="multipart/form-data">
            <div class="card"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                <div class="form-check form-switch mb-0 fs-15"><input class="form-check-input" type="checkbox" role="switch" name="on" value="1" id="festOn"<?= $cfg['on'] ? ' checked' : '' ?>><label class="form-check-label fw-semibold" for="festOn">Decorate the website and dashboard on festivals</label></div>
                <div class="ms-md-auto small">
                    <?php if ($now): ?><span class="badge bg-success-subtle text-success fs-12"><i class="ri-gift-line"></i> Now: <?= e($now['name']) ?> till <?= e(date('j M', strtotime($now['to']))) ?><?= $now['pct'] ? ' · ' . (int) $now['pct'] . '% off' : '' ?></span>
                    <?php else: ?><span class="text-muted">No festival running today.</span><?php endif; ?>
                </div>
            </div></div>
            <div class="card"><div class="card-body">
                <div class="table-responsive">
                    <style>@media(max-width:767.98px){.pb-fest-tbl thead{display:none}.pb-fest-tbl,.pb-fest-tbl tbody{display:block}.pb-fest-tbl tr{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;border:1px solid var(--vz-border-color,#e9ebec);border-radius:8px;padding:10px;margin-bottom:10px}.pb-fest-tbl td{display:block;border:0;padding:0;background:none!important}.pb-fest-tbl td.w{grid-column:1/-1}.pb-fest-tbl td[data-l]::before{content:attr(data-l);display:block;font-size:11px;color:#878a99;margin-bottom:2px}}</style>
                    <table class="table align-middle mb-0 pb-fest-tbl">
                        <thead><tr class="small text-muted"><th>Festival</th><th>Date</th><th>Shows</th><th style="width:90px">Days before</th><th style="width:90px">Days after</th><th style="width:100px">Offer % off</th><th>Offer note <span class="fw-normal">(optional)</span></th><th>Picture</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $r):
                            $slug = $r['slug'];
                            $c = $cfg['f'][$slug];
                            $w = $r['w'];
                            $running = $w && $w['from'] <= $today && $today <= $w['to'];
                            $th = $themes[$slug] ?? ['#6b7280', '#9ca3af']; ?>
                            <tr<?= $running ? ' class="table-success"' : '' ?>>
                                <td class="text-nowrap w"><span class="d-inline-block rounded-circle me-1 align-middle" style="width:12px;height:12px;background:linear-gradient(135deg,<?= e($th[0]) ?>,<?= e($th[1]) ?>)"></span><b><?= e($r['f'][0]) ?></b><?= $running ? ' <span class="badge bg-success">Now</span>' : '' ?></td>
                                <td class="w" data-l="Date"><?php if ($r['f'][1] !== ''): ?><span class="text-nowrap"><?= e($w ? date('d M Y', strtotime($w['date'])) : '') ?></span>
                                    <?php else: ?><input type="date" name="date[<?= e($slug) ?>]" value="<?= e($r['date']) ?>" class="form-control form-control-sm<?= !$w ? ' is-invalid' : '' ?>" style="min-width:min(140px,100%)" title="<?= !$w ? 'This date has passed: set next year\'s date' : 'Date changes every year' ?>"><?php endif; ?></td>
                                <td class="small text-nowrap w" data-l="Shows"><?= $w ? e($w['from'] === $w['to'] ? date('j M Y', strtotime($w['from'])) . ' (1 day)' : date('j M', strtotime($w['from'])) . ' – ' . date('j M Y', strtotime($w['to']))) : '<span class="text-danger">set the date</span>' ?></td>
                                <td data-l="Days before"><input type="number" name="f[<?= e($slug) ?>][b]" min="0" max="6" value="<?= (int) $c['b'] ?>" class="form-control form-control-sm"></td>
                                <td data-l="Days after"><input type="number" name="f[<?= e($slug) ?>][a]" min="0" max="6" value="<?= (int) $c['a'] ?>" class="form-control form-control-sm"></td>
                                <td data-l="Offer % off"><input type="number" name="f[<?= e($slug) ?>][pct]" min="0" max="90" value="<?= (int) $c['pct'] ?>" class="form-control form-control-sm" placeholder="0"></td>
                                <td class="w" data-l="Offer note"><input type="text" name="f[<?= e($slug) ?>][txt]" maxlength="80" value="<?= e($c['txt'] !== '' ? $c['txt'] : pb_festival_default_note($slug)) ?>" class="form-control form-control-sm" placeholder="e.g. Diwali offer: 20% off all plans" style="min-width:min(200px,100%)"></td>
                                <td class="w" data-l="Picture in the top bar"><?php $pu = pb_festival_picture_url($slug, $cfg); ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($pu !== ''): ?><img src="<?= e($pu) ?>" alt="" style="height:30px;width:auto;max-width:60px"><?php endif; ?>
                                        <label class="btn btn-sm btn-soft-secondary mb-0 text-nowrap" title="Upload a picture (transparent PNG or WebP, max 1 MB)"><i class="ri-image-add-line"></i><input type="file" name="pic[<?= e($slug) ?>]" accept="image/png,image/webp,image/gif,image/jpeg" hidden onchange="this.parentNode.classList.add('btn-success');this.parentNode.title=this.files[0]?this.files[0].name:''"></label>
                                        <?php if ($c['pic'] !== ''): ?><label class="small text-nowrap mb-0"><input type="checkbox" name="rm_pic[<?= e($slug) ?>]" value="1"> remove</label><?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-nowrap w">
                                    <a class="btn btn-sm btn-soft-secondary" href="<?= e(main_url()) ?>/?fest_preview=<?= e($slug) ?>" target="_blank" rel="noopener" data-no-pjax title="See it on the website"><i class="ri-global-line"></i></a>
                                    <a class="btn btn-sm btn-soft-secondary" href="<?= e(main_url()) ?>/dashboard/superadmin/festivals?fest_preview=<?= e($slug) ?>" data-no-pjax title="See it on the dashboard"><i class="ri-dashboard-line"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                    <button class="btn btn-primary"><i class="ri-save-line"></i> Save</button>
                    <span class="small text-muted">Preview buttons show only the look (only you see it); prices change only on the real days.</span>
                </div>
            </div></div>
        </form>
        <div class="card"><div class="card-body small">
            <h5 class="fs-15"><i class="ri-information-line text-primary"></i> How it works</h5>
            <ul class="mb-0">
                <li><b>Shows:</b> from "days before" the festival till "days after" it, then it goes away by itself. Every festival runs at least 3 and at most 7 days in all (the day itself counts as one); other numbers are set right by themselves when you save. A visitor who closes the card does not see it again for that festival; the light snow falls once per visit and stops by itself.</li>
                <li><b>Picture:</b> moves to and fro in the empty part of the top bar of the website and the dashboard (never over its text; left out on small phones). Christmas has Santa's sleigh built in; upload your own for any day, best a PNG or WebP with a see-through background. Days without a picture show their emoji there.</li>
                <li><b>Offer note:</b> shown on the card while the offer runs. <code>{pct}</code> becomes the % and <code>{till}</code> the last day, so the note stays right when you change the %.</li>
                <li><b>Offer % off:</b> 0 = no offer, only the greeting. With a number, Basic and Pro prices on the website, the pay window and Billing drop by that % for the days shown, with the old price struck through. The card says "<i>20% off all plans till 1 Nov</i>" unless you write your own note.</li>
                <li><b>Dates:</b> most days are fixed or worked out by themselves (Mother's, Father's and Friendship Day). Easter is worked out by itself too. Festivals that follow the Hindu or Islamic calendar (Holi, Eid, Navratri, Diwali, Karwa Chauth, Phool Dei, Harela, Egas and others) move every year: set them once a year (red = date not set or passed; a day without a date simply does not run). The festival mail uses the same dates; special days like Women's Day only change the look.</li>
            </ul>
        </div></div>
    </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
