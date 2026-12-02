<?php
/** Tiny dependency-free SVG chart helpers (no JS library needed). */
class Chart
{
    /** Fill a date series (last $days days) from rows of ['d' => 'Y-m-d', 'c' => n]. */
    public static function dailySeries(array $rows, int $days = 14): array
    {
        $map = array_column($rows, 'c', 'd');
        $labels = $vals = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $labels[] = date('d M', strtotime($d));
            $vals[] = (int)($map[$d] ?? 0);
        }
        return [$labels, $vals];
    }

    public static function area(array $labels, array $vals, string $color = '#4f46e5', string $unit = 'registrations'): string
    {
        $w = 600; $h = 230; $l = 34; $r = 12; $t = 14; $b = 30;
        $n = count($vals); if ($n < 2) return '<p class="muted">Not enough data yet.</p>';
        $max = max(4, max($vals)); $max = (int)(ceil($max / 4) * 4);
        $x = fn($i) => $l + ($w - $l - $r) * $i / ($n - 1);
        $y = fn($v) => $t + ($h - $t - $b) * (1 - $v / $max);
        $id = 'g' . substr(md5($color . implode(',', $vals)), 0, 6);
        $s = "<svg class=\"chart\" viewBox=\"0 0 $w $h\" role=\"img\" aria-label=\"Registrations over time\">"
           . "<defs><linearGradient id=\"$id\" x1=\"0\" y1=\"0\" x2=\"0\" y2=\"1\"><stop offset=\"0\" stop-color=\"$color\" stop-opacity=\".35\"/><stop offset=\"1\" stop-color=\"$color\" stop-opacity=\"0\"/></linearGradient></defs>";
        for ($g = 0; $g <= 4; $g++) {
            $v = $max * $g / 4; $yy = $y($v);
            $s .= "<line x1=\"$l\" x2=\"" . ($w - $r) . "\" y1=\"$yy\" y2=\"$yy\" stroke=\"#e4e7ee\" stroke-dasharray=\"3 4\"/><text x=\"" . ($l - 6) . "\" y=\"" . ($yy + 4) . "\" font-size=\"10\" fill=\"#667085\" text-anchor=\"end\">" . (int)$v . "</text>";
        }
        $pts = []; foreach ($vals as $i => $v) $pts[] = round($x($i), 1) . ',' . round($y($v), 1);
        $s .= '<polygon points="' . $l . ',' . ($h - $b) . ' ' . implode(' ', $pts) . ' ' . ($w - $r) . ',' . ($h - $b) . "\" fill=\"url(#$id)\"/>";
        $s .= '<polyline points="' . implode(' ', $pts) . "\" fill=\"none\" stroke=\"$color\" stroke-width=\"2.5\" stroke-linejoin=\"round\" stroke-linecap=\"round\"/>";
        foreach ($vals as $i => $v) {
            $s .= '<circle cx="' . round($x($i), 1) . '" cy="' . round($y($v), 1) . "\" r=\"4\" fill=\"#fff\" stroke=\"$color\" stroke-width=\"2\"><title>" . e($labels[$i]) . ": $v $unit</title></circle>";
            if ($i % 2 === 0 || $n < 9) $s .= '<text x="' . round($x($i), 1) . '" y="' . ($h - 10) . '" font-size="10" fill="#667085" text-anchor="middle">' . e($labels[$i]) . '</text>';
        }
        return $s . '</svg>';
    }

    /** @param array $segs list of [label, value, color] */
    public static function donut(array $segs, string $centerTop, string $centerLabel): string
    {
        $total = array_sum(array_column($segs, 1)); $r = 62; $c = 2 * M_PI * $r;
        $s = '<div class="donut-wrap"><svg class="donut" viewBox="0 0 160 160" role="img"><circle cx="80" cy="80" r="' . $r . '" fill="none" stroke="#eceff5" stroke-width="22"/>';
        $off = 0;
        if ($total > 0) foreach ($segs as [$lab, $val, $col]) {
            if ($val <= 0) continue;
            $len = $c * $val / $total;
            $s .= '<circle cx="80" cy="80" r="' . $r . '" fill="none" stroke="' . $col . '" stroke-width="22" stroke-dasharray="' . round($len, 2) . ' ' . round($c - $len, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '" transform="rotate(-90 80 80)"><title>' . e($lab) . ': ' . $val . '</title></circle>';
            $off += $len;
        }
        $s .= '<text x="80" y="82" text-anchor="middle" font-size="26" font-weight="800" fill="#1d2433">' . e($centerTop) . '</text>'
            . '<text x="80" y="100" text-anchor="middle" font-size="10" fill="#667085">' . e($centerLabel) . '</text></svg><ul class="legend">';
        foreach ($segs as [$lab, $val, $col]) $s .= '<li><i style="background:' . $col . '"></i>' . e($lab) . ' <b>' . (int)$val . '</b></li>';
        return $s . '</ul></div>';
    }
}
