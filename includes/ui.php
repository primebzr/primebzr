<?php
/* Small view helpers used by the dashboards (KPI tiles, charts, page titles). */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

/** Page title bar with breadcrumb. */
function ui_title($title, $subtitle = '', $actionsHtml = '')
{
    echo '<div class="row"><div class="col-12"><div class="page-title-box d-sm-flex align-items-center justify-content-between">';
    echo '<div><h4 class="mb-sm-0">' . e($title) . '</h4>' . ($subtitle !== '' ? '<p class="text-muted mb-0 mt-1">' . e($subtitle) . '</p>' : '') . '</div>';
    echo '<div class="page-title-right d-flex gap-2 align-items-center">' . $actionsHtml . '</div>';
    echo '</div></div></div>';
}

/** KPI tile with an animated number. $opts: decimals, prefix, suffix, sub (html), href. */
function ui_kpi($label, $value, $icon, $tone = 'primary', array $opts = [])
{
    $attr = 'data-count="' . e((string) (0 + $value)) . '"';
    foreach (['decimals', 'prefix', 'suffix'] as $k) {
        if (isset($opts[$k])) {
            $attr .= ' data-' . $k . '="' . e($opts[$k]) . '"';
        }
    }
    $inner = '<div class="card-body"><div class="d-flex align-items-center gap-3">'
        . '<span class="pb-kpi-icon pb-soft-' . e($tone) . '"><i class="' . e($icon) . '"></i></span>'
        . '<div class="flex-grow-1 min-w-0"><div class="pb-kpi-label text-truncate">' . e($label) . '</div>'
        . '<div class="pb-kpi-value" ' . $attr . '>' . e(($opts['prefix'] ?? '') . number_format((float) $value, (int) ($opts['decimals'] ?? 0)) . ($opts['suffix'] ?? '')) . '</div>'
        . (isset($opts['sub']) ? '<div class="small text-muted mt-1">' . $opts['sub'] . '</div>' : '')
        . '</div></div></div>';
    $card = '<div class="card pb-kpi pb-soft-' . e($tone) . '">' . $inner . '</div>';
    if (!empty($opts['href'])) {
        $card = '<a href="' . e($opts['href']) . '" class="text-reset text-decoration-none">' . $card . '</a>';
    }
    echo $card;
}

/** A chart card rendered with ApexCharts. $config is the ApexCharts options array. */
function ui_chart($id, $title, array $config, $height = 300, $headerHtml = '')
{
    $config['chart'] = array_merge(['height' => $height, 'toolbar' => ['show' => false], 'fontFamily' => 'inherit',
        'animations' => ['enabled' => true, 'easing' => 'easeinout', 'speed' => 900]], $config['chart'] ?? []);
    // Phones: shorter chart, smaller text.
    if (!isset($config['responsive'])) {
        $config['responsive'] = [['breakpoint' => 576, 'options' => ['chart' => ['height' => min(230, (int) round($height * .72))],
            'legend' => ['fontSize' => '11px', 'itemMargin' => ['horizontal' => 4, 'vertical' => 0]]]]];
    }
    echo '<div class="card"><div class="card-header d-flex align-items-center"><h5 class="card-title mb-0 flex-grow-1">' . e($title) . '</h5>' . $headerHtml . '</div>';
    echo '<div class="card-body"><div id="' . e($id) . '" class="pb-chart" style="min-height:' . (int) $height . 'px"></div></div></div>';
    echo '<script>document.addEventListener("DOMContentLoaded",function(){if(window.ApexCharts){var c=new ApexCharts(document.getElementById('
        . json_encode($id) . '),' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '); (window.pbCharts = window.pbCharts || []).push(c); c.render();}});</script>';
}

/** Last $days dates as 'Y-m-d' => 0 (for filling chart series). */
function ui_days($days)
{
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $out[date('Y-m-d', strtotime("-$i days"))] = 0;
    }
    return $out;
}

/** Runs a prepared query and returns all rows. */
function db_rows($sql, $types = '', array $params = [])
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_value($sql, $types = '', array $params = [])
{
    $rows = db_rows($sql, $types, $params);
    return $rows ? reset($rows[0]) : null;
}

/** SQL expression turning the legacy 'd-m-Y h:i:s A' text column into a DATETIME. */
function sql_date($column = 'created_at')
{
    return "STR_TO_DATE($column, '%d-%m-%Y %r')";
}

/** "3 hours ago" style text for a unix time. */
function time_ago($ts)
{
    $ts = (int) $ts;
    if ($ts <= 0) {
        return 'never';
    }
    $d = time() - $ts;
    if ($d < 60) {
        return 'just now';
    }
    foreach ([86400 * 30 => 'month', 86400 * 7 => 'week', 86400 => 'day', 3600 => 'hour', 60 => 'minute'] as $sec => $name) {
        if ($d >= $sec) {
            $n = (int) floor($d / $sec);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

/** Result code => [label, bootstrap colour, chart colour]. */
function result_meta()
{
    return [1 => ['Complete', 'success', '#0ab39c'], 3 => ['Terminate', 'danger', '#f06548'], 2 => ['Quota Full', 'warning', '#f7b84b'],
            4 => ['Security Term', 'info', '#299cdb'], 0 => ['In Progress', 'secondary', '#878a99']];
}

/** Leads per day per result for the last $days days, optionally for one owner / filters. */
function leads_by_day($days, $where = '1=1', $types = '', array $params = [])
{
    // Days are counted in the account's time zone (the MySQL session uses the same offset).
    $rows = db_rows('SELECT DATE(FROM_UNIXTIME(a.created_ts)) d, a.result r, COUNT(*) c FROM assign a FORCE INDEX (idx_assign_owner_cover) WHERE ' . $where
        . ' AND a.created_ts >= ? GROUP BY d, r', $types . 'i', array_merge($params, [day_start($days - 1)]));
    return leads_by_day_rows($days, $rows);
}

/** Chart data from rows of d (Y-m-d), r (result) and c (count); rows for the same day and result are added up. */
function leads_by_day_rows($days, array $rows)
{
    $series = [];
    foreach (result_meta() as $code => $m) {
        $series[$code] = ui_days($days);
    }
    foreach ($rows as $r) {
        if (isset($series[(int) $r['r']][$r['d']])) {
            $series[(int) $r['r']][$r['d']] += (int) $r['c'];
        }
    }
    $out = [];
    foreach (result_meta() as $code => $m) {
        $out[] = ['name' => $m[0], 'data' => array_values($series[$code])];
    }
    return ['series' => $out, 'labels' => array_map(function ($d) {
        return date('d M', strtotime($d));
    }, array_keys(ui_days($days))), 'colors' => array_column(array_values(result_meta()), 2)];
}

/** Logo of the dashboard; with no logo uploaded (a fresh sold copy) the name as text, or its first letter when small. */
function brand_logo_img($file, $small = false, $fit = true)
{
    $file = basename((string) $file);
    if ($file !== '' && is_file(PB_ROOT . '/dashboard/storage/' . $file)) {
        // $fit = false: the page CSS sizes it (phone top bar).
        return '<img src="' . e(storage_url($file)) . '" alt="' . e(setting('site_name')) . '"' . ($fit ? ' style="max-width: 100%; max-height: 100%; object-fit: contain;"' : '') . '>';
    }
    $name = (string) setting('site_name');
    if ($small) {
        return '<span style="display:inline-flex;width:32px;height:32px;border-radius:8px;background:#4f46e5;color:#fff;align-items:center;justify-content:center;font-weight:700;font-size:16px;vertical-align:middle">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
    }
    return '<span style="font-weight:700;font-size:19px;color:#1f2937;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:inline-block;max-width:100%;vertical-align:middle">' . e($name) . '</span>';
}
