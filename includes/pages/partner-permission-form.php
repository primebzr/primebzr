<?php
/**
 * Partner permission editor. Expects $permissionData (array), $partner (row or null).
 * Every permission is a switch with a plain label; projects and vendors are tick lists with search.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}
$schema = partner_permission_schema();
$loginId = current_user_id();
$selectedPids = array_map('strval', $permissionData['pids'] ?? []);
$selectedVendors = array_map('strval', $permissionData['vendor_ids'] ?? []);

$groupInfo = [
    'module' => ['Pages the partner can open', 'ri-layout-grid-line', 'Turn off a page and it disappears from their menu.'],
    'action' => ['Buttons the partner can use', 'ri-cursor-line', 'Without these the partner can only look.'],
    'lead' => ['Data the partner can see', 'ri-eye-line', 'Columns in tables, reports and exports. Turn off anything they should not see, like CPI.'],
    'redirect' => ['Redirect URLs the partner can see', 'ri-links-line', 'The vendor redirect links on vendor and assign pages.'],
];
$labels = [
    'reports' => 'Leads report', 'vendors' => 'Vendor list', 'addvendors' => 'Add vendor', 'projects' => 'Project list',
    'addprojects' => 'Add project', 'leads' => 'Leads', 'redirects' => 'Redirect URLs',
    'assign' => 'Assign vendors', 'view' => 'Open project', 'edit' => 'Edit', 'delete' => 'Delete', 'export' => 'Export CSV', 'share' => 'Copy vendor link',
    'project_id' => 'Project ID', 'project_name' => 'Project name', 'cpi' => 'CPI', 'client_name' => 'Client name', 'target' => 'Target',
    'optimistic_quotas' => 'Quota', 'description' => 'Description', 'vendor_id' => 'Vendor ID', 'vendor_name' => 'Vendor name',
    'user_id' => 'Respondent ID', 'assign_id' => 'Assign ID', 'total_success' => 'Completes', 'total_terminate' => 'Terminates',
    'total_quotafull' => 'Quota full', 'total_security_terminate' => 'Security terms', 'survey_result' => 'Result',
    'country_name' => 'Country', 'project_url' => 'Survey link', 'ip_address' => 'IP address', 'created_at' => 'Dates', 'mail' => 'Vendor email',
    'success_url' => 'Complete URL', 'terminate_url' => 'Terminate URL', 'quotafull_url' => 'Quota full URL', 'security_terminate_url' => 'Security URL',
];

$switchCard = function ($group, $step) use ($schema, $groupInfo, $labels, $permissionData) {
    $info = $groupInfo[$group];
    $on = 0;
    foreach ($schema[$group] as $key) {
        if (isset($permissionData[$group][$key])) { $on++; }
    }
    echo '<div class="card pb-perm-card" data-group="' . e($group) . '"><div class="card-header d-flex flex-wrap align-items-center gap-2">';
    echo '<span class="pb-perm-step">' . e($step) . '</span><div class="flex-grow-1"><h5 class="card-title mb-0"><i class="' . $info[1] . ' me-1 text-primary"></i>' . e($info[0]) . '</h5>';
    echo '<small class="text-muted">' . e($info[2]) . '</small></div>';
    echo '<span class="badge bg-primary-subtle text-primary pb-perm-count">' . $on . ' / ' . count($schema[$group]) . '</span>';
    echo '<div class="btn-group btn-group-sm"><button type="button" class="btn btn-light pb-perm-all">All</button><button type="button" class="btn btn-light pb-perm-none">None</button></div></div>';
    echo '<div class="card-body"><div class="pb-perm-grid">';
    foreach ($schema[$group] as $key) {
        $id = $group . '_' . $key;
        $checked = isset($permissionData[$group][$key]) ? ' checked' : '';
        echo '<label class="pb-perm-item form-check form-switch" for="' . e($id) . '">';
        echo '<input type="checkbox" class="form-check-input" role="switch" name="' . e($group) . '[' . e($key) . ']" value="show" id="' . e($id) . '"' . $checked . '>';
        echo '<span class="form-check-label">' . e(isset($labels[$key]) ? $labels[$key] : ucwords(str_replace('_', ' ', $key))) . '</span></label>';
    }
    echo '</div></div></div>';
};

// Latest projects plus any already chosen (even if older).
$projectRows = db_rows('SELECT pid, pname, cname FROM project WHERE login_id = ? ORDER BY id DESC LIMIT 500', 'i', [$loginId]);
$seen = [];
foreach ($projectRows as $p) { $seen[(string) $p['pid']] = true; }
$missing = array_values(array_diff($selectedPids, array_keys($seen)));
if ($missing) {
    $projectRows = array_merge(db_rows('SELECT pid, pname, cname FROM project WHERE login_id = ? AND pid IN (' . implode(',', array_fill(0, count($missing), '?')) . ')',
        'i' . str_repeat('s', count($missing)), array_merge([$loginId], $missing)), $projectRows);
}
$vendorRows = db_rows('SELECT vendor_id, name FROM vendors WHERE status = 1 AND login_id = ? ORDER BY name', 'i', [$loginId]);

$pickList = function ($name, array $rows, array $selected, $valueKey, $textFn, $emptyText) {
    echo '<div class="pb-pick" data-name="' . e($name) . '">';
    echo '<div class="d-flex flex-wrap gap-2 mb-2"><div class="position-relative flex-grow-1"><i class="ri-search-line pb-pick-ico"></i><input type="search" class="form-control pb-pick-search" placeholder="Search"></div>';
    echo '<div class="btn-group btn-group-sm"><button type="button" class="btn btn-light pb-pick-all">Tick shown</button><button type="button" class="btn btn-light pb-pick-none">Clear</button></div></div>';
    echo '<div class="pb-pick-list">';
    if (!$rows) {
        echo '<div class="text-muted small p-3">' . e($emptyText) . '</div>';
    }
    foreach ($rows as $r) {
        $v = (string) $r[$valueKey];
        $text = $textFn($r);
        echo '<label class="pb-pick-row" data-text="' . e(strtolower($v . ' ' . $text)) . '"><input type="checkbox" class="form-check-input" name="' . e($name) . '[]" value="' . e($v) . '"'
            . (in_array($v, $selected, true) ? ' checked' : '') . '> <span class="font-monospace small">' . e($v) . '</span> <span>' . e($text) . '</span></label>';
    }
    echo '</div><div class="small mt-2 pb-pick-note"></div></div>';
};
?>
<?php
// Ready-made access levels: one tap ticks the right switches below. "Custom" opens the switches.
$allLead = $schema['lead'];
$pbPresets = [
    'view' => ['View only', 'ri-eye-line', 'Sees projects, vendors and leads. Cannot add, edit, delete or export.', [
        'module' => ['reports', 'vendors', 'projects', 'leads'],
        'action' => ['view'],
        'lead' => array_values(array_diff($allLead, ['cpi', 'ip_address', 'mail'])),
        'redirect' => [],
    ]],
    'team' => ['Team member', 'ri-team-line', 'Runs projects with you: add, edit, assign vendors, export. Cannot delete.', [
        'module' => $schema['module'],
        'action' => ['assign', 'view', 'edit', 'export', 'share'],
        'lead' => $allLead,
        'redirect' => $schema['redirect'],
    ]],
    'client' => ['Client view', 'ri-user-star-line', 'For your survey client: leads report of their projects and CSV export. No vendor details, no CPI.', [
        'module' => ['reports', 'leads'],
        'action' => ['export'],
        'lead' => ['project_id', 'project_name', 'target', 'user_id', 'total_success', 'total_terminate', 'total_quotafull', 'total_security_terminate', 'survey_result', 'country_name', 'created_at'],
        'redirect' => [],
    ]],
];
// Which preset matches the saved permissions (edit page); a new partner starts on "View only".
$pbPick = $partner ? 'custom' : 'view';
if ($partner) {
    foreach ($pbPresets as $pk => $pv) {
        $same = true;
        foreach ($pv[3] as $g => $keys) {
            $have = array_keys(array_filter((array) ($permissionData[$g] ?? [])));
            sort($have); $want = $keys; sort($want);
            if ($have !== $want) { $same = false; break; }
        }
        if ($same) { $pbPick = $pk; break; }
    }
} else {
    $permissionData = array_merge($permissionData, array_map(function ($keys) { return array_fill_keys($keys, 'show'); }, $pbPresets['view'][3]));
}
$pbPresetJson = [];
foreach ($pbPresets as $pk => $pv) { $pbPresetJson[$pk] = $pv[3]; }
?>
<form action="<?= e(base_url()) ?>/dashboard/function/partnerFunction.php" method="post" id="permissionForm" class="pb-perm-form" data-presets="<?= e(json_encode($pbPresetJson)) ?>">
    <?php if ($partner): ?>
        <input type="hidden" name="user_id" value="<?= e($partner['user_id']) ?>">
    <?php endif; ?>

    <div class="card pb-pp">
        <div class="card-body">
            <div class="pb-pp-step"><span class="pb-perm-step">1</span><div><h5 class="mb-0">Who is this partner?</h5><small class="text-muted">Only you see this name. It helps you find them in the list.</small></div></div>
            <input type="text" name="partner_name" id="partner_name" class="form-control form-control-lg pb-pp-name" maxlength="255" value="<?= e($partner['name'] ?? '') ?>" placeholder="For example: Rahul (field team) or Client X">

            <div class="pb-pp-step mt-4"><span class="pb-perm-step">2</span><div><h5 class="mb-0">What can they do?</h5><small class="text-muted">Pick one. You can fine-tune it below or change it any time.</small></div></div>
            <div class="pb-pp-presets" role="radiogroup">
                <?php foreach ($pbPresets as $pk => $pv): ?>
                    <label class="pb-pp-card"><input type="radio" name="pb_preset" value="<?= e($pk) ?>"<?= $pbPick === $pk ? ' checked' : '' ?>>
                        <span class="pb-pp-ico"><i class="<?= $pv[1] ?>"></i></span><b><?= e($pv[0]) ?></b><small><?= e($pv[2]) ?></small><i class="ri-checkbox-circle-fill pb-pp-tick"></i></label>
                <?php endforeach; ?>
                <label class="pb-pp-card"><input type="radio" name="pb_preset" value="custom"<?= $pbPick === 'custom' ? ' checked' : '' ?>>
                    <span class="pb-pp-ico"><i class="ri-settings-3-line"></i></span><b>Custom</b><small>Choose every page, button and column yourself.</small><i class="ri-checkbox-circle-fill pb-pp-tick"></i></label>
            </div>

            <div class="pb-pp-step mt-4"><span class="pb-perm-step">3</span><div><h5 class="mb-0">Which projects and vendors?</h5><small class="text-muted">Keep "All" or limit the partner to a few.</small></div></div>
            <div class="row g-3">
                <?php foreach ([['pids', 'Projects', 'ri-folder-2-line', $projectRows, $selectedPids, 'pid', function ($r) { return trim($r['pname'] . ($r['cname'] !== '' ? ' · ' . $r['cname'] : '')); }, 'No projects yet.'],
                                ['vendor_ids', 'Vendors', 'ri-store-2-line', $vendorRows, $selectedVendors, 'vendor_id', function ($r) { return (string) $r['name']; }, 'No vendors yet.']] as $pc):
                    $only = count($pc[4]) > 0; ?>
                <div class="col-lg-6">
                    <div class="pb-pp-scope" data-scope="<?= e($pc[0]) ?>">
                        <div class="pb-pp-scope-head"><i class="<?= $pc[2] ?> text-primary"></i> <b><?= e($pc[1]) ?></b>
                            <div class="pb-pp-seg ms-auto">
                                <label><input type="radio" name="pb_scope_<?= e($pc[0]) ?>" value="all"<?= $only ? '' : ' checked' ?>><span>All <?= e(strtolower($pc[1])) ?></span></label>
                                <label><input type="radio" name="pb_scope_<?= e($pc[0]) ?>" value="only"<?= $only ? ' checked' : '' ?>><span>Only selected</span></label>
                            </div>
                        </div>
                        <div class="pb-pp-scope-body"<?= $only ? '' : ' hidden' ?>>
                            <?php $pickList($pc[0], $pc[3], $pc[4], $pc[5], $pc[6], $pc[7]); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <details class="pb-pp-adv"<?= $pbPick === 'custom' ? ' open' : '' ?>>
        <summary><i class="ri-equalizer-line"></i> Fine-tune permissions <small class="text-muted">pages, buttons, columns and redirect links</small><i class="ri-arrow-down-s-line ms-auto pb-pp-caret"></i></summary>
        <?php $switchCard('module', 'a'); ?>
        <?php $switchCard('action', 'b'); ?>
        <?php $switchCard('lead', 'c'); ?>
        <?php $switchCard('redirect', 'd'); ?>
    </details>

    <div class="pb-perm-save">
        <?php if ($partner): ?>
            <button type="submit" name="update_permission" value="1" class="btn btn-primary btn-lg"><i class="ri-save-3-line"></i> Save changes</button>
        <?php else: ?>
            <button type="submit" name="insert_permission" value="1" class="btn btn-primary btn-lg"><i class="ri-user-add-line"></i> Create partner login</button>
        <?php endif; ?>
    </div>
</form>
<script>
(function () {
    var form = document.getElementById('permissionForm');
    if (!form) { return; }
    var presets = {};
    try { presets = JSON.parse(form.getAttribute('data-presets')) || {}; } catch (e) {}
    function count(card) {
        var all = card.querySelectorAll('.pb-perm-item input'), on = 0;
        for (var i = 0; i < all.length; i++) { if (all[i].checked) { on++; } }
        var b = card.querySelector('.pb-perm-count');
        if (b) { b.textContent = on + ' / ' + all.length; }
    }
    function countAll() { Array.prototype.forEach.call(form.querySelectorAll('.pb-perm-card'), count); }
    function note(pick) {
        var n = pick.querySelectorAll('.pb-pick-row input:checked').length;
        var el = pick.querySelector('.pb-pick-note');
        el.innerHTML = n ? '<span class="text-primary fw-semibold">' + n + ' selected</span>: the partner sees only these.' : '<span class="text-warning fw-semibold">Nothing selected yet.</span> Tick at least one.';
    }
    function applyPreset(key) {
        var p = presets[key];
        if (!p) { return; }
        Array.prototype.forEach.call(form.querySelectorAll('.pb-perm-item input'), function (box) {
            var m = box.name.match(/^(\w+)\[(\w+)\]$/);
            box.checked = !!(m && p[m[1]] && p[m[1]].indexOf(m[2]) > -1);
        });
        countAll();
    }
    form.addEventListener('click', function (ev) {
        var t = ev.target.closest ? ev.target.closest('button') : null;
        if (!t) { return; }
        var card = t.closest('.pb-perm-card'), pick = t.closest('.pb-pick'), i, boxes;
        if (card && (t.classList.contains('pb-perm-all') || t.classList.contains('pb-perm-none'))) {
            boxes = card.querySelectorAll('.pb-perm-item input');
            for (i = 0; i < boxes.length; i++) { boxes[i].checked = t.classList.contains('pb-perm-all'); }
            count(card); markCustom();
        }
        if (pick && (t.classList.contains('pb-pick-all') || t.classList.contains('pb-pick-none'))) {
            boxes = pick.querySelectorAll('.pb-pick-row');
            for (i = 0; i < boxes.length; i++) {
                if (t.classList.contains('pb-pick-none')) { boxes[i].querySelector('input').checked = false; }
                else if (boxes[i].style.display !== 'none') { boxes[i].querySelector('input').checked = true; }
            }
            note(pick);
        }
    });
    function markCustom() { var c = form.querySelector('input[name=pb_preset][value=custom]'); if (c) { c.checked = true; } }
    form.addEventListener('change', function (ev) {
        var t = ev.target, card = t.closest('.pb-perm-card'), pick = t.closest('.pb-pick');
        if (t.name === 'pb_preset') {
            if (t.value === 'custom') { form.querySelector('.pb-pp-adv').open = true; } else { applyPreset(t.value); }
            return;
        }
        if (t.name && t.name.indexOf('pb_scope_') === 0) {
            var body = t.closest('.pb-pp-scope').querySelector('.pb-pp-scope-body');
            body.hidden = t.value !== 'only';
            return;
        }
        if (card) { count(card); markCustom(); }
        if (pick) { note(pick); }
    });
    form.addEventListener('input', function (ev) {
        if (!ev.target.classList.contains('pb-pick-search')) { return; }
        var q = ev.target.value.trim().toLowerCase(), rows = ev.target.closest('.pb-pick').querySelectorAll('.pb-pick-row');
        for (var i = 0; i < rows.length; i++) { rows[i].style.display = !q || rows[i].getAttribute('data-text').indexOf(q) !== -1 ? '' : 'none'; }
    });
    form.addEventListener('submit', function (ev) {
        var bad = null;
        Array.prototype.forEach.call(form.querySelectorAll('.pb-pp-scope'), function (s) {
            var only = s.querySelector('input[value=only]').checked, boxes = s.querySelectorAll('.pb-pick-row input');
            if (!only) { Array.prototype.forEach.call(boxes, function (b) { b.checked = false; }); }
            else if (!s.querySelector('.pb-pick-row input:checked') && !bad) { bad = s; }
        });
        if (bad) {
            ev.preventDefault(); ev.stopImmediatePropagation();
            bad.classList.add('is-bad'); bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(function () { bad.classList.remove('is-bad'); }, 2500);
        }
    }, true);
    Array.prototype.forEach.call(form.querySelectorAll('.pb-pick'), note);
    countAll();
})();
</script>
