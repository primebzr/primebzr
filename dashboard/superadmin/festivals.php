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
$mailFest = mail_festivals();
$today = date('Y-m-d');
$rows = [];
$stat = ['offer' => 0, 'need' => 0, 'soon' => 0];
foreach (pb_festival_list() as $slug => $fv) {
    $w = pb_festival_window($slug, $cfg);
    $th = $themes[$slug] ?? ['#6b7280', '#9ca3af', ['✨'], []];
    $running = $w && $w['from'] <= $today && $today <= $w['to'];
    $daysTo = $w ? (int) round((strtotime($w['from'] . ' 12:00') - strtotime($today . ' 12:00')) / 86400) : null;
    $r = [
        'slug' => $slug, 'f' => $fv, 'w' => $w, 'th' => $th, 'running' => $running, 'daysTo' => $daysTo,
        'moving' => $fv[1] === '',
        'date' => $fv[1] === '' ? (string) (pb_festival_dates()[$slug] ?? '') : ($w ? $w['date'] : ''),
        'kind' => isset($mailFest[$slug]) ? 'festival' : 'day',
        'emoji' => pb_festival_emoji(['theme' => $th, 'slug' => $slug]),
    ];
    $r['soon'] = $running || ($daysTo !== null && $daysTo <= 60);
    $stat['offer'] += $cfg['f'][$slug]['pct'] > 0 ? 1 : 0;
    $stat['need'] += $w ? 0 : 1;
    $stat['soon'] += $r['soon'] ? 1 : 0;
    $rows[] = $r;
}
usort($rows, function ($a, $b) {
    return strcmp($a['w'] ? $a['w']['from'] : '9999', $b['w'] ? $b['w']['from'] : '9999');
});
$next = null;
foreach ($rows as $r) {
    if ($r['w'] && !$r['running']) {
        $next = $r;
        break;
    }
}
$fmtRange = function ($w) {
    return $w['from'] === $w['to'] ? date('j M Y', strtotime($w['from'])) : date('j M', strtotime($w['from'])) . ' – ' . date('j M Y', strtotime($w['to']));
};
include __DIR__ . '/../header.php';
?>
<style>
.pbf-hero{border-radius:16px;color:#fff;padding:20px 22px;display:flex;flex-wrap:wrap;gap:14px 22px;align-items:center;box-shadow:0 10px 30px rgba(0,0,0,.12)}
.pbf-hero .e{font-size:44px;line-height:1}.pbf-hero h3{color:#fff;margin:0;font-size:20px}.pbf-hero p{margin:2px 0 0;opacity:.92}
.pbf-hero .pbf-big{font-size:26px;font-weight:800;line-height:1}.pbf-hero .btn{background:rgba(255,255,255,.18);border:0;color:#fff}.pbf-hero .btn:hover{background:rgba(255,255,255,.3);color:#fff}
.pbf-next{border:1px dashed var(--vz-border-color,#e9ebec);border-radius:14px;padding:14px 18px;display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center}
.pbf-tabs .btn{border-radius:999px}
.pbf-card{position:relative;border:1px solid var(--vz-border-color,#e9ebec);border-radius:14px;background:var(--vz-card-bg,#fff);overflow:hidden;height:100%;display:flex;flex-direction:column}
.pbf-card:before{content:"";position:absolute;left:0;top:0;right:0;height:4px;background:linear-gradient(90deg,var(--c1),var(--c2))}
.pbf-card.is-now{box-shadow:0 0 0 2px var(--c1)}
.pbf-head{display:flex;gap:12px;align-items:center;padding:16px 16px 8px}
.pbf-head .e{width:46px;height:46px;flex:none;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;background:linear-gradient(135deg,var(--c1),var(--c2))}
.pbf-head b{display:block;font-size:15px}.pbf-sub{font-size:12.5px;color:var(--vz-secondary-color,#878a99)}
.pbf-meta{display:flex;flex-wrap:wrap;gap:6px;padding:0 16px 12px}
.pbf-chip{font-size:12px;border-radius:999px;padding:3px 10px;background:var(--vz-light,#f3f6f9);white-space:nowrap}
.pbf-chip.off{background:linear-gradient(135deg,var(--c1),var(--c2));color:#fff;font-weight:700}
.pbf-chip.warn{background:#fee2e2;color:#b91c1c;font-weight:600}.pbf-chip.now{background:#dcfce7;color:#15803d;font-weight:700}
.pbf-foot{margin-top:auto;display:flex;gap:6px;align-items:center;padding:10px 16px;border-top:1px solid var(--vz-border-color,#e9ebec)}
.pbf-edit{padding:14px 16px;border-top:1px solid var(--vz-border-color,#e9ebec);background:var(--vz-light,#f8f9fa)}
.pbf-edit label.l{font-size:12px;font-weight:600;color:var(--vz-secondary-color,#878a99);margin-bottom:4px;display:block}
.pbf-pct .btn{padding:2px 9px;font-size:12px;border-radius:999px}
.pbf-save{position:sticky;bottom:0;z-index:5;background:var(--vz-card-bg,#fff);border-top:1px solid var(--vz-border-color,#e9ebec);padding:12px 16px;margin:0 -12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;box-shadow:0 -6px 16px rgba(0,0,0,.05)}
.pbf-card[hidden]{display:none!important}
</style>
<div class="page-content">
    <div class="container-fluid">
        <?php ui_title('Festivals & offers', 'Your website and dashboard dress up by themselves for each festival, and plan prices drop when you set an offer.'); ?>
        <form method="post" enctype="multipart/form-data" id="pbfForm">
            <div class="row g-3 mb-3">
                <div class="col-lg-8">
                    <?php if ($now): $nf = null; foreach ($rows as $x) { if ($x['slug'] === $now['slug']) { $nf = $x; } } ?>
                        <div class="pbf-hero" style="background:linear-gradient(135deg,<?= e($now['theme'][0]) ?>,<?= e($now['theme'][1]) ?>)">
                            <div class="e"><?= $nf ? $nf['emoji'] : '🎉' ?></div>
                            <div class="flex-grow-1">
                                <div class="small text-uppercase fw-semibold" style="opacity:.85;letter-spacing:.06em">Running now</div>
                                <h3><?= e($now['name']) ?></h3>
                                <p>Till <?= e(date('j M Y', strtotime($now['to']))) ?><?= $now['pct'] ? ' · plan prices are ' . (int) $now['pct'] . '% off' : ' · greeting only, no offer' ?></p>
                            </div>
                            <?php if ($now['pct']): ?><div class="text-center"><div class="pbf-big"><?= (int) $now['pct'] ?>% OFF</div><div class="small" style="opacity:.9">ends in <b data-pb-end="<?= (int) (strtotime($now['to'] . ' 23:59:59') * 1000) ?>"></b></div></div><?php endif; ?>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm" href="<?= e(main_url()) ?>/" target="_blank" rel="noopener" data-no-pjax><i class="ri-global-line"></i> Website</a>
                                <?php if ($nf): ?><button type="button" class="btn btn-sm" data-pbf-open="<?= e($now['slug']) ?>"><i class="ri-pencil-line"></i> Edit</button><?php endif; ?>
                            </div>
                        </div>
                    <?php elseif ($next): ?>
                        <div class="pbf-hero" style="background:linear-gradient(135deg,<?= e($next['th'][0]) ?>,<?= e($next['th'][1]) ?>)">
                            <div class="e"><?= $next['emoji'] ?></div>
                            <div class="flex-grow-1">
                                <div class="small text-uppercase fw-semibold" style="opacity:.85;letter-spacing:.06em">No festival today · next up</div>
                                <h3><?= e($next['f'][0]) ?></h3>
                                <p>Starts <?= e(date('j M Y', strtotime($next['w']['from']))) ?> (in <?= (int) $next['daysTo'] ?> day<?= $next['daysTo'] == 1 ? '' : 's' ?>)<?= $cfg['f'][$next['slug']]['pct'] ? ' · ' . (int) $cfg['f'][$next['slug']]['pct'] . '% off' : '' ?></p>
                            </div>
                            <button type="button" class="btn btn-sm" data-pbf-open="<?= e($next['slug']) ?>"><i class="ri-pencil-line"></i> Edit</button>
                        </div>
                    <?php endif; ?>
                    <?php if ($now && $next): ?>
                        <div class="pbf-next mt-3">
                            <span style="font-size:26px"><?= $next['emoji'] ?></span>
                            <div class="flex-grow-1"><div class="small text-muted">Next up</div><b><?= e($next['f'][0]) ?></b> <span class="text-muted small">· <?= e($fmtRange($next['w'])) ?> · in <?= (int) $next['daysTo'] ?> day<?= $next['daysTo'] == 1 ? '' : 's' ?></span></div>
                            <?php if ($cfg['f'][$next['slug']]['pct']): ?><span class="pbf-chip off" style="--c1:<?= e($next['th'][0]) ?>;--c2:<?= e($next['th'][1]) ?>"><?= (int) $cfg['f'][$next['slug']]['pct'] ?>% OFF</span><?php endif; ?>
                            <button type="button" class="btn btn-sm btn-soft-primary" data-pbf-open="<?= e($next['slug']) ?>">Edit</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4">
                    <div class="card h-100 mb-0"><div class="card-body">
                        <div class="form-check form-switch fs-15 mb-3"><input class="form-check-input" type="checkbox" role="switch" name="on" value="1" id="festOn"<?= $cfg['on'] ? ' checked' : '' ?>><label class="form-check-label fw-semibold" for="festOn">Festival look &amp; offers are on</label></div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="pbf-chip"><b><?= count($rows) ?></b> days in the list</span>
                            <span class="pbf-chip"><b><?= (int) $stat['offer'] ?></b> with an offer</span>
                            <span class="pbf-chip"><b><?= (int) $stat['soon'] ?></b> in the next 60 days</span>
                            <?php if ($stat['need']): ?><span class="pbf-chip warn"><b><?= (int) $stat['need'] ?></b> need a date</span><?php endif; ?>
                        </div>
                        <p class="small text-muted mb-0 mt-3">Each festival runs 3 to 7 days. Prices drop only on those days. Click <b>Edit</b> on a card to change it, then <b>Save</b> at the bottom.</p>
                    </div></div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <div class="btn-group pbf-tabs flex-wrap gap-1" role="group" aria-label="Show">
                    <button type="button" class="btn btn-sm btn-primary" data-pbf-tab="soon">Coming up (<?= (int) $stat['soon'] ?>)</button>
                    <button type="button" class="btn btn-sm btn-soft-primary" data-pbf-tab="festival">Festivals</button>
                    <button type="button" class="btn btn-sm btn-soft-primary" data-pbf-tab="day">Special days</button>
                    <button type="button" class="btn btn-sm btn-soft-primary" data-pbf-tab="offer">With offer</button>
                    <?php if ($stat['need']): ?><button type="button" class="btn btn-sm btn-soft-danger" data-pbf-tab="need">Need a date (<?= (int) $stat['need'] ?>)</button><?php endif; ?>
                    <button type="button" class="btn btn-sm btn-soft-primary" data-pbf-tab="all">All (<?= count($rows) ?>)</button>
                </div>
                <input type="search" class="form-control form-control-sm ms-md-auto" style="max-width:240px" placeholder="Search a festival…" id="pbfSearch" aria-label="Search a festival">
            </div>

            <div class="row g-3 align-items-start" id="pbfGrid">
                <?php foreach ($rows as $r):
                    $slug = $r['slug'];
                    $c = $cfg['f'][$slug];
                    $w = $r['w'];
                    $pu = pb_festival_picture_url($slug, $cfg); ?>
                <div class="col-md-6 col-xxl-4 pbf-col" data-kind="<?= e($r['kind']) ?>" data-soon="<?= $r['soon'] ? 1 : 0 ?>" data-offer="<?= $c['pct'] > 0 ? 1 : 0 ?>" data-need="<?= $w ? 0 : 1 ?>" data-name="<?= e(mb_strtolower($r['f'][0])) ?>">
                    <div class="pbf-card<?= $r['running'] ? ' is-now' : '' ?>" id="pbf-<?= e($slug) ?>" style="--c1:<?= e($r['th'][0]) ?>;--c2:<?= e($r['th'][1]) ?>">
                        <div class="pbf-head">
                            <div class="e"><?= $r['emoji'] ?></div>
                            <div class="flex-grow-1 min-w-0">
                                <b><?= e($r['f'][0]) ?></b>
                                <div class="pbf-sub"><?= $w ? e(date('D, j M Y', strtotime($w['date']))) : 'Date not set' ?><?= $r['kind'] === 'day' ? ' · special day' : '' ?></div>
                            </div>
                        </div>
                        <div class="pbf-meta">
                            <?php if ($r['running']): ?><span class="pbf-chip now">● Running now</span>
                            <?php elseif ($w): ?><span class="pbf-chip">in <?= (int) $r['daysTo'] ?> day<?= $r['daysTo'] == 1 ? '' : 's' ?></span>
                            <?php else: ?><span class="pbf-chip warn">Set this year's date</span><?php endif; ?>
                            <?php if ($w): ?><span class="pbf-chip" data-pbf-range><?= e($fmtRange($w)) ?> · <?= (int) ($c['b'] + $c['a'] + 1) ?> days</span><?php endif; ?>
                            <?php if ($c['pct'] > 0): ?><span class="pbf-chip off" data-pbf-offchip><?= (int) $c['pct'] ?>% OFF</span><?php else: ?><span class="pbf-chip" data-pbf-offchip>No offer</span><?php endif; ?>
                        </div>
                        <div class="pbf-foot">
                            <button type="button" class="btn btn-sm btn-soft-primary" data-pbf-toggle aria-expanded="false"><i class="ri-pencil-line"></i> Edit</button>
                            <a class="btn btn-sm btn-soft-secondary ms-auto" href="<?= e(main_url()) ?>/?fest_preview=<?= e($slug) ?>" target="_blank" rel="noopener" data-no-pjax title="Preview on the website (only you see it)"><i class="ri-global-line"></i></a>
                            <a class="btn btn-sm btn-soft-secondary" href="<?= e(main_url()) ?>/dashboard/superadmin/festivals?fest_preview=<?= e($slug) ?>" data-no-pjax title="Preview on the dashboard (only you see it)"><i class="ri-dashboard-line"></i></a>
                        </div>
                        <div class="pbf-edit" hidden>
                            <div class="row g-2">
                                <?php if ($r['moving']): ?>
                                <div class="col-12">
                                    <label class="l" for="d-<?= e($slug) ?>">Date this year <span class="fw-normal">(changes every year)</span></label>
                                    <input type="date" id="d-<?= e($slug) ?>" name="date[<?= e($slug) ?>]" value="<?= e($r['date']) ?>" class="form-control form-control-sm<?= !$w ? ' is-invalid' : '' ?>">
                                </div>
                                <?php endif; ?>
                                <div class="col-12">
                                    <label class="l">Offer on plans</label>
                                    <div class="d-flex align-items-center gap-2 flex-wrap pbf-pct">
                                        <div class="input-group input-group-sm" style="width:110px"><input type="number" name="f[<?= e($slug) ?>][pct]" min="0" max="90" value="<?= (int) $c['pct'] ?>" class="form-control" aria-label="Offer % off"><span class="input-group-text">% off</span></div>
                                        <?php foreach ([0, 5, 10, 15, 20] as $q): ?><button type="button" class="btn btn-light" data-pbf-pct="<?= $q ?>"><?= $q ? $q . '%' : 'None' ?></button><?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="l" for="b-<?= e($slug) ?>">Start (days before)</label>
                                    <select id="b-<?= e($slug) ?>" name="f[<?= e($slug) ?>][b]" class="form-select form-select-sm" data-pbf-days><?php for ($i = 0; $i <= 6; $i++): ?><option value="<?= $i ?>"<?= $i === (int) $c['b'] ? ' selected' : '' ?>><?= $i ?: 'On the day' ?></option><?php endfor; ?></select>
                                </div>
                                <div class="col-6">
                                    <label class="l" for="a-<?= e($slug) ?>">End (days after)</label>
                                    <select id="a-<?= e($slug) ?>" name="f[<?= e($slug) ?>][a]" class="form-select form-select-sm" data-pbf-days><?php for ($i = 0; $i <= 6; $i++): ?><option value="<?= $i ?>"<?= $i === (int) $c['a'] ? ' selected' : '' ?>><?= $i ?: 'On the day' ?></option><?php endfor; ?></select>
                                </div>
                                <div class="col-12 small" data-pbf-dayslabel></div>
                                <div class="col-12">
                                    <label class="l" for="t-<?= e($slug) ?>">Offer note <span class="fw-normal">({pct} = the %, {till} = last day)</span></label>
                                    <input type="text" id="t-<?= e($slug) ?>" name="f[<?= e($slug) ?>][txt]" maxlength="80" value="<?= e($c['txt'] !== '' ? $c['txt'] : pb_festival_default_note($slug)) ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="l">Picture in the top bar <span class="fw-normal">(PNG/WebP with see-through background, max 1 MB)</span></label>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <?php if ($pu !== ''): ?><img src="<?= e($pu) ?>" alt="" style="height:34px;width:auto;max-width:70px"><?php else: ?><span class="fs-20"><?= $r['emoji'] ?></span><?php endif; ?>
                                        <label class="btn btn-sm btn-soft-secondary mb-0"><i class="ri-image-add-line"></i> <span>Upload</span><input type="file" name="pic[<?= e($slug) ?>]" accept="image/png,image/webp,image/gif,image/jpeg" hidden onchange="this.parentNode.classList.add('btn-success');this.previousElementSibling.textContent=this.files[0]?this.files[0].name.slice(0,18):'Upload'"></label>
                                        <?php if ($c['pic'] !== ''): ?><label class="small mb-0"><input type="checkbox" name="rm_pic[<?= e($slug) ?>]" value="1"> remove mine</label><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="col-12 text-center text-muted py-4" id="pbfEmpty" hidden>No festival matches.</div>
            </div>

            <div class="pbf-save mt-3">
                <button class="btn btn-primary"><i class="ri-save-line"></i> Save changes</button>
                <span class="small text-muted" id="pbfDirty">Changes are kept only after you save.</span>
            </div>
        </form>

        <div class="card mt-3"><div class="card-body small">
            <details>
                <summary class="fw-semibold"><i class="ri-information-line text-primary"></i> How it works</summary>
                <ul class="mb-0 mt-2">
                    <li><b>Look:</b> a greeting card, lights in the top bar, a cap on the logo, the day's picture moving in the empty part of the top bar, light snow inside the top bar, a welcome popup and a gift box on the website.</li>
                    <li><b>Days:</b> every festival runs at least 3 and at most 7 days (the day itself counts as one). Other numbers are set right by themselves when you save.</li>
                    <li><b>Offer:</b> 0 = greeting only. With a %, Basic and Pro prices on the website, the pay window and Billing drop for those days, with the old price struck through.</li>
                    <li><b>Dates:</b> most days are fixed or worked out by themselves (Easter, Mother's, Father's and Friendship Day). Festivals on the Hindu or Islamic calendar move every year: set them once a year (red = date not set or passed). The festival mail uses the same dates.</li>
                    <li><b>Preview:</b> the <i class="ri-global-line"></i> and <i class="ri-dashboard-line"></i> buttons show the look only to you; prices change only on the real days.</li>
                </ul>
            </details>
        </div></div>
    </div>
</div>
<script>
(function () {
    var grid = document.getElementById('pbfGrid'), cols = [].slice.call(grid.querySelectorAll('.pbf-col')), tab = 'soon', q = '';
    function show() {
        var n = 0;
        cols.forEach(function (c) {
            var ok = (tab === 'all' || (tab === 'soon' && c.dataset.soon === '1') || (tab === 'festival' && c.dataset.kind === 'festival') || (tab === 'day' && c.dataset.kind === 'day') || (tab === 'offer' && c.dataset.offer === '1') || (tab === 'need' && c.dataset.need === '1'))
                && (!q || c.dataset.name.indexOf(q) !== -1);
            c.hidden = !ok; n += ok ? 1 : 0;
        });
        document.getElementById('pbfEmpty').hidden = n > 0;
    }
    document.querySelectorAll('[data-pbf-tab]').forEach(function (b) {
        b.addEventListener('click', function () {
            tab = b.getAttribute('data-pbf-tab');
            document.querySelectorAll('[data-pbf-tab]').forEach(function (x) { var on = x === b; x.classList.toggle('btn-primary', on); x.classList.toggle('btn-soft-primary', !on && !x.classList.contains('btn-soft-danger')); });
            show();
        });
    });
    document.getElementById('pbfSearch').addEventListener('input', function () { q = this.value.trim().toLowerCase(); if (q) { tab = 'all'; } show(); });
    function open(card, yes) {
        var ed = card.querySelector('.pbf-edit'), t = card.querySelector('[data-pbf-toggle]');
        ed.hidden = !yes; t.setAttribute('aria-expanded', yes ? 'true' : 'false');
        t.innerHTML = yes ? '<i class="ri-arrow-up-s-line"></i> Close' : '<i class="ri-pencil-line"></i> Edit';
    }
    grid.addEventListener('click', function (e) {
        var t = e.target.closest('[data-pbf-toggle]');
        if (t) { var card = t.closest('.pbf-card'); open(card, card.querySelector('.pbf-edit').hidden); return; }
        var p = e.target.closest('[data-pbf-pct]');
        if (p) { var inp = p.closest('.pbf-card').querySelector('input[name$="[pct]"]'); inp.value = p.getAttribute('data-pbf-pct'); inp.dispatchEvent(new Event('input', { bubbles: true })); }
    });
    document.querySelectorAll('[data-pbf-open]').forEach(function (b) {
        b.addEventListener('click', function () {
            var card = document.getElementById('pbf-' + b.getAttribute('data-pbf-open'));
            if (!card) { return; }
            card.closest('.pbf-col').hidden = false; open(card, true);
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
    function days(card) {
        var b = +card.querySelector('select[name$="[b]"]').value, a = +card.querySelector('select[name$="[a]"]').value, n = b + a + 1, el = card.querySelector('[data-pbf-dayslabel]');
        el.innerHTML = n < 3 ? '<span class="text-warning">Runs ' + n + ' day' + (n > 1 ? 's' : '') + ': will be made 3 days when you save.</span>' : (n > 7 ? '<span class="text-warning">Runs ' + n + ' days: will be cut to 7 days when you save.</span>' : '<span class="text-muted">Runs ' + n + ' days in all.</span>');
    }
    var dirty = false;
    grid.addEventListener('input', function (e) {
        var card = e.target.closest('.pbf-card'); if (!card) { return; }
        if (e.target.matches('[data-pbf-days]')) { days(card); }
        if (e.target.name && /\[pct\]$/.test(e.target.name)) { var v = +e.target.value || 0, ch = card.querySelector('[data-pbf-offchip]'); ch.textContent = v > 0 ? v + '% OFF' : 'No offer'; ch.classList.toggle('off', v > 0); }
        if (!dirty) { dirty = true; var d = document.getElementById('pbfDirty'); d.textContent = 'You have unsaved changes.'; d.classList.remove('text-muted'); d.classList.add('text-warning', 'fw-semibold'); }
    });
    grid.addEventListener('change', function (e) { if (e.target.matches('[data-pbf-days]')) { grid.dispatchEvent(new Event('input')); days(e.target.closest('.pbf-card')); } });
    grid.querySelectorAll('.pbf-card').forEach(days);
    document.getElementById('pbfForm').addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    show();
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
