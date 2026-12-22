<?php
/*
 * Server-side lists: paging, search, date range and sorting read from the URL,
 * so only one page of rows is ever loaded, however big the table is.
 *
 *   $st = list_state(['id' => 'a.id'], 'id');
 *   ... COUNT(*) with your filters, then  LIMIT $st['per'] OFFSET $st['offset'] ...
 *   list_toolbar($st, [...]);  list_pager($st, $total);
 */

/** Allowed "rows per page" choices. */
function list_per_page_choices()
{
    return [25, 50, 100, 250];
}

/**
 * Reads page, per, q, from, to and sort from the URL.
 * $sorts maps a public sort key to a SQL column. Dates are read in the account's time zone.
 */
function list_state(array $sorts = [], $defaultSort = '', $defaultDir = 'desc', $defaultDays = 0)
{
    $per = (int) ($_GET['per'] ?? 50);
    if (!in_array($per, list_per_page_choices(), true)) {
        $per = 50;
    }
    $page = max(1, min(100000, (int) ($_GET['page'] ?? 1)));
    $q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 2000));

    $from = list_parse_day($_GET['from'] ?? '');
    $to = list_parse_day($_GET['to'] ?? '');
    // Lists with $defaultDays open on the last N days; the "All time" chip (all=1) shows everything.
    $dflt = false;
    if ($defaultDays > 0 && !$from && !$to && empty($_GET['all']) && (string) ($_GET['export'] ?? '') === '') {
        $to = list_parse_day(date('Y-m-d'));
        $from = strtotime('-' . ((int) $defaultDays - 1) . ' days', $to);
        $dflt = true;
    }
    if ($from && $to && $from > $to) {
        $tmp = $from;
        $from = $to;
        $to = $tmp;
    }
    $sort = (string) ($_GET['sort'] ?? $defaultSort);
    if (!isset($sorts[$sort])) {
        $sort = $defaultSort;
    }
    $dir = strtolower((string) ($_GET['dir'] ?? $defaultDir)) === 'asc' ? 'asc' : 'desc';

    return [
        'page' => $page,
        'per' => $per,
        'offset' => ($page - 1) * $per,
        'q' => $q,
        'from' => $from ? date('Y-m-d', $from) : '',
        'to' => $to ? date('Y-m-d', $to) : '',
        'fromTs' => $from ?: 0,
        'toTs' => $to ? strtotime('+1 day', $to) : 0, // end is exclusive (start of the next day)
        'sort' => $sort,
        'dir' => $dir,
        'orderSql' => isset($sorts[$sort]) ? $sorts[$sort] . ' ' . strtoupper($dir) : '',
        'dflt' => $dflt,
    ];
}

/** "2026-12-31" => unix time of local midnight, or 0. */
function list_parse_day($value)
{
    $value = (string) $value;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return 0;
    }
    $t = strtotime($value . ' 00:00:00');
    return $t ? $t : 0;
}

/**
 * From / To always show the dates of the data on screen. With no dates picked, the list shows everything
 * and From / To are filled with its first and last day, so the export link always carries a real range
 * and exports exactly what the page shows. $minTs / $maxTs come from MIN() / MAX() of the date column.
 * Export requests are left alone: they must carry their own From and To.
 */
function list_auto_dates(array &$st, $minTs, $maxTs)
{
    if (($st['from'] !== '' && $st['to'] !== '') || ($_GET['export'] ?? '') !== '') {
        return;
    }
    $today = date('Y-m-d');
    $st['auto'] = $st['from'] === '' && $st['to'] === '';
    if ($st['from'] === '') {
        $st['from'] = (int) $minTs > 0 ? min(date('Y-m-d', (int) $minTs), $today) : $today;
    }
    if ($st['to'] === '') {
        $st['to'] = (int) $maxTs > 0 ? min(date('Y-m-d', (int) $maxTs), $today) : $today;
    }
    if ($st['to'] < $st['from']) {
        $st['to'] = $st['from'];
    }
}

/** First and last unix time of a column for the WHERE given, ignoring empty (0) values: [min, max]. */
function list_date_span($table, $column, $whereSql, $types, array $params)
{
    $r = db_rows("SELECT MIN(NULLIF($column, 0)) mn, MAX($column) mx FROM $table WHERE $whereSql", $types, $params);
    return $r ? [(int) $r[0]['mn'], (int) $r[0]['mx']] : [0, 0];
}

/** Adds the date range of $st to a WHERE list for a unix-time column. */
function list_where_dates(array $st, $column, array &$where, &$types, array &$params)
{
    if ($st['fromTs']) {
        $where[] = "$column >= ?";
        $types .= 'i';
        $params[] = $st['fromTs'];
    }
    if ($st['toTs']) {
        $where[] = "$column < ?";
        $types .= 'i';
        $params[] = $st['toTs'];
    }
}

/** Adds "IN (?, ?, ...)" for a list of values. */
function list_where_in($column, array $values, array &$where, &$types, array &$params, $type = 's')
{
    if (!$values) {
        $where[] = '1 = 0';
        return;
    }
    $where[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
    $types .= str_repeat($type, count($values));
    $params = array_merge($params, array_values($values));
}

/** Escapes % and _ so user text is matched literally in LIKE. */
function like_escape($text)
{
    return addcslashes((string) $text, '\\%_');
}

/** The current URL with some query values changed (null removes a value). */
function list_url(array $change = [])
{
    $q = array_merge($_GET, $change);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '' || ($k === 'export' && !isset($change['export']))) {
            unset($q[$k]);
        }
    }
    $path = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
    return $path . ($q ? '?' . http_build_query($q) : '');
}

/** A sortable table header cell. */
function list_th($label, $key, array $st, $class = '')
{
    $active = $st['sort'] === $key;
    $dir = $active && $st['dir'] === 'desc' ? 'asc' : 'desc';
    $icon = $active ? ($st['dir'] === 'asc' ? 'ri-arrow-up-s-fill' : 'ri-arrow-down-s-fill') : 'ri-expand-up-down-line opacity-50';
    return '<th scope="col" class="' . e($class) . '"><a class="pb-sort' . ($active ? ' active' : '') . '" href="'
        . e(list_url(['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . ' <i class="' . $icon . '"></i></a></th>';
}

/**
 * Search box, date range with quick picks, rows-per-page and an export button.
 * Options: placeholder, dates (bool), filters (extra HTML inside the form), export (URL or ''), exportLocked (bool), total.
 */
function list_toolbar(array $st, array $o = [])
{
    $placeholder = $o['placeholder'] ?? 'Search…';
    $phShort = $o['short'] ?? 'Search…';
    $showDates = $o['dates'] ?? true;
    $today = date('Y-m-d');
    $presets = [
        'Today' => [$today, $today],
        '7 days' => [date('Y-m-d', strtotime('-6 days')), $today],
        '30 days' => [date('Y-m-d', strtotime('-29 days')), $today],
        'This month' => [date('Y-m-01'), $today],
        'Last month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))],
    ];
    $keep = '';
    foreach ($_GET as $k => $v) {
        if (!in_array($k, ['q', 'from', 'to', 'page', 'per', 'export', 'all'], true) && is_scalar($v) && empty($o['own'][$k])) {
            $keep .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        }
    }
    // Active filters (dates, extra selects) - shown as a count on the phone "Filters" button.
    $auto = !empty($st['auto']);
    $active = $auto || !empty($st['dflt']) ? 0 : (empty($st['from']) ? 0 : 1) + (empty($st['to']) ? 0 : 1);
    foreach (array_keys((array) ($o['own'] ?? [])) as $k) {
        if (isset($_GET[$k]) && $_GET[$k] !== '') { $active++; }
    }
    echo '<form method="get" class="pb-toolbar row g-2 align-items-end mb-3" role="search">' . $keep;
    echo '<div class="col col-md"><label class="form-label small text-muted mb-1 d-none d-md-block">Search</label><div class="position-relative">'
        . '<i class="ri-search-line pb-toolbar-icon"></i><input type="search" name="q" class="form-control ps-5" value="' . e($st['q']) . '" placeholder="' . e($placeholder) . '" data-ph-short="' . e($phShort) . '" title="' . e($placeholder) . '" enterkeyhint="search"></div></div>';
    echo '<div class="col-auto d-md-none"><button type="button" class="btn btn-light pb-tb-toggle" aria-expanded="false" onclick="var f=this.closest(\'form\');f.classList.toggle(\'open\');this.setAttribute(\'aria-expanded\',f.classList.contains(\'open\'))">'
        . '<i class="ri-equalizer-line"></i> Filters' . ($active ? ' <span class="badge bg-primary rounded-pill">' . $active . '</span>' : '') . '</button></div>';
    echo '<div class="pb-tb-more">';
    if ($showDates) {
        echo '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">From</label><input type="date" name="from" class="form-control" value="' . e($st['from']) . '" max="' . $today . '"></div>';
        echo '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">To</label><input type="date" name="to" class="form-control" value="' . e($st['to']) . '" max="' . $today . '"></div>';
    }
    echo $o['filters'] ?? '';
    echo '<div class="col-6 col-md-auto"><label class="form-label small text-muted mb-1">Rows</label><select name="per" class="form-select" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">';
    foreach (list_per_page_choices() as $n) {
        echo '<option' . ($n === $st['per'] ? ' selected' : '') . '>' . $n . '</option>';
    }
    echo '</select></div>';
    echo '<div class="col-6 col-md-auto d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="ri-filter-3-line"></i> Apply</button>'
        . '<a href="' . e(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') . (isset($o['resetKeep']) ? '?' . http_build_query($o['resetKeep']) : '')) . '" class="btn btn-light" title="Clear filters"><i class="ri-refresh-line"></i></a></div>';
    echo '</div></form>';

    echo '<div class="pb-presets d-flex flex-wrap align-items-center gap-2 mb-3">';
    echo '<div class="pb-presets-chips">';
    if ($showDates) {
        echo '<a class="btn btn-sm ' . ($auto ? 'btn-primary' : 'btn-soft-secondary') . ' rounded-pill" href="' . e(list_url(['from' => null, 'to' => null, 'page' => null, 'all' => 1])) . '">All time</a>';
        foreach ($presets as $label => $r) {
            $on = !$auto && $st['from'] === $r[0] && $st['to'] === $r[1];
            echo '<a class="btn btn-sm ' . ($on ? 'btn-primary' : 'btn-soft-secondary') . ' rounded-pill" href="' . e(list_url(['from' => $r[0], 'to' => $r[1], 'page' => null, 'all' => null])) . '">' . e($label) . '</a>';
        }
    }
    echo '</div>';
    $rangeNote = '';
    if (!empty($o['export'])) {
        // The export carries the From / To shown on screen (also when they were filled in automatically).
        if ($showDates && $st['from'] !== '' && $st['to'] !== '' && (empty($_GET['from']) || empty($_GET['to']))) {
            $o['export'] .= (strpos($o['export'], '?') === false ? '?' : '&') . http_build_query(['from' => $st['from'], 'to' => $st['to']]);
        }
        if ($showDates && $st['from'] !== '' && $st['to'] !== '') {
            $rangeNote = ' title="' . e('Exports ' . fmt_date(strtotime($st['from'])) . ' to ' . fmt_date(strtotime($st['to']))) . '"';
        }
        echo '<div class="ms-auto pb-presets-export">';
        if (!empty($o['exportLocked'])) {
            echo '<button type="button" class="btn btn-sm btn-outline-success" data-pb-export-locked="' . (is_partner_session() ? 'partner' : 'owner') . '"><i class="ri-lock-line"></i> Export CSV</button>';
        } elseif (!empty($o['exportGuard'])) {
            echo '<button type="button" class="btn btn-sm btn-outline-success" data-pb-export-msg="' . e($o['exportGuard']) . '"><i class="ri-file-excel-2-line"></i> Export CSV'
                . (isset($o['total']) ? ' (' . number_format((int) $o['total']) . ')' : '') . '</button>';
        } else {
            echo '<a class="btn btn-sm btn-success" href="' . e($o['export']) . '"' . $rangeNote . '><i class="ri-file-excel-2-line"></i> Export CSV'
                . (isset($o['total']) ? ' (' . number_format((int) $o['total']) . ')' : '') . '</a>';
        }
        echo '</div>';
    }
    echo '</div>';
}

/**
 * Export limits, so a huge account never builds one giant file that hangs the browser or Excel.
 * $needDates: From and To are required (leads). Returns '' when the export may run, else a message.
 */
function export_guard(array $st, $total, $needDates = false, $maxRows = 100000, $maxDays = 92)
{
    $from = (string) ($st['from'] ?? '');
    $to = (string) ($st['to'] ?? '');
    if ($needDates && ($from === '' || $to === '')) {
        return 'Pick a From and a To date first (up to ' . $maxDays . ' days), then export.';
    }
    if ($from !== '' && $to !== '') {
        $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($days > $maxDays) {
            return 'The date range is ' . number_format($days) . ' days. Export up to ' . $maxDays . ' days at a time.';
        }
    }
    if ((int) $total > $maxRows) {
        return number_format((int) $total) . ' rows match. Export up to ' . number_format($maxRows) . ' rows at a time: pick a shorter date range.';
    }
    if ((int) $total === 0) {
        return 'Nothing to export for these filters.';
    }
    return '';
}

/** Stops an export request that breaks the limits (plain text answer). */
function export_guard_stop($msg)
{
    if ($msg !== '') {
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        exit($msg);
    }
}

/** "Showing 51–100 of 12,345" + page links. */
function list_pager(array $st, $total)
{
    $total = (int) $total;
    $pages = max(1, (int) ceil($total / $st['per']));
    $page = $st['page'];
    $first = $total && $st['offset'] < $total ? $st['offset'] + 1 : 0;
    $last = $first ? min($total, $st['offset'] + $st['per']) : 0;
    echo '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pb-pager">';
    if ($total && !$first) {
        echo '<div class="text-muted small">This page is empty. <a href="' . e(list_url(['page' => null])) . '">Go to page 1</a> (' . number_format($total) . ' rows in total)</div>';
    } else {
        echo '<div class="text-muted small">Showing <b>' . number_format($first) . '–' . number_format($last) . '</b> of <b>' . number_format($total) . '</b></div>';
    }
    if ($pages > 1) {
        $link = function ($p, $label, $disabled = false, $active = false) {
            echo '<li class="page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '') . '"><a class="page-link" href="'
                . e(list_url(['page' => $p > 1 ? $p : null])) . '">' . $label . '</a></li>';
        };
        // Phone: prev, "page / pages", next.
        echo '<ul class="pagination pb-pg pb-pg-sm mb-0 d-sm-none">';
        $link($page - 1, '<i class="ri-arrow-left-s-line"></i>', $page <= 1);
        echo '<li class="page-item disabled pb-pg-now"><span class="page-link">Page <b>' . number_format($page) . '</b> of ' . number_format($pages) . '</span></li>';
        $link(min($page + 1, $pages), '<i class="ri-arrow-right-s-line"></i>', $page >= $pages);
        echo '</ul>';
        echo '<ul class="pagination pb-pg mb-0 d-none d-sm-flex">';
        $link($page - 1, '<i class="ri-arrow-left-s-line"></i>', $page <= 1);
        $shown = array_unique(array_filter([1, 2, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages - 1, $pages], function ($p) use ($pages) {
            return $p >= 1 && $p <= $pages;
        }));
        sort($shown);
        $prev = 0;
        foreach ($shown as $p) {
            if ($p - $prev > 1) {
                echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $link($p, number_format($p), false, $p === $page);
            $prev = $p;
        }
        $link(min($page + 1, $pages), '<i class="ri-arrow-right-s-line"></i>', $page >= $pages);
        echo '</ul>';
    }
    echo '</div>';
}

/** True inside the partner panel. */
function is_partner_session()
{
    return !empty($_SESSION['user']['partner_id']);
}

/** Starts a CSV download (UTF-8 with BOM so Excel shows every language). */
function csv_start($filename, array $header)
{
    @set_time_limit(0);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    return $out;
}

/** Writes one CSV row; cells that start with = + - @ are prefixed so Excel never runs them as formulas. */
function csv_row($out, array $cells)
{
    foreach ($cells as $i => $c) {
        $c = (string) $c;
        if ($c !== '' && strpos("=+-@\t\r", $c[0]) !== false) {
            $c = "'" . $c;
        }
        $cells[$i] = $c;
    }
    fputcsv($out, $cells);
}
