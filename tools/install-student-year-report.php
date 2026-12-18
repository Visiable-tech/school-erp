<?php
// Adds only a route include/menu link. Also reverts the previous Admission Year
// column installer if it was applied; no controller or full sidebar replacement.
$root = dirname(__DIR__);
$routePath = $root.'/routes/web.php';
$menuPath = $root.'/resources/views/partials/admin/menus/students.blade.php';
$listPath = $root.'/resources/views/students/index.blade.php';
$files = [$routePath,$menuPath,$listPath,$root.'/routes/student_year_report.php',$root.'/resources/views/students/year-report.blade.php',$root.'/app/Http/Controllers/StudentYearReportController.php'];
foreach ($files as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "Missing expected file: $file\n");
        exit(1);
    }
}
$raw = [];
$normalized = [];
foreach ([$routePath,$menuPath,$listPath] as $path) {
    $raw[$path] = file_get_contents($path);
    if ($raw[$path] === false) {
        fwrite(STDERR, "Cannot read $path\n"); exit(1);
    }
    $normalized[$path] = str_replace("\r\n", "\n", $raw[$path]);
}
$r = $normalized[$routePath];
$m = $normalized[$menuPath];
$l = $normalized[$listPath];
$require = "require __DIR__.'/student_year_report.php';";
if (!str_contains($r, 'student_year_report.php')) {
    $anchor = "->name('students.index');";
    if (substr_count($r,$anchor)!==1) {
        fwrite(STDERR,"Student route anchor not found uniquely. No changes written.\n"); exit(1);
    }
    $r = str_replace($anchor,$anchor."\n\n    ".$require,$r);
}
if (!str_contains($m, "route('students.year-report')")) {
    $start = strpos($m, "route('students.index')");
    $stop = $start === false ? false : strpos($m, '@endcan', $start);
    if ($stop === false || strpos(substr($m,$start,$stop-$start),'Student List')===false) {
        fwrite(STDERR,"Student sidebar anchor not found. No changes written.\n"); exit(1);
    }
    $end = $stop + strlen('@endcan');
    $link = <<<'BLADE'


                @can('student.view')
                    @if(\Illuminate\Support\Facades\Route::has('students.year-report'))
                        <a href="{{ route('students.year-report') }}"
                            class="{{ request()->routeIs('students.year-report') ? 'active' : '' }}">
                            <i class="bi bi-calendar-range me-2"></i>
                            Year-wise Student Report
                        </a>
                    @endif
                @endcan
BLADE;
    $m = substr_replace($m,$link,$end,0);
}
// Remove only the exact previous optional installer modification, if present.
$oldInclude = "@include('students.partials.admission-year')";
if (str_contains($l,$oldInclude)) {
    $priorHeader = '~(?m)^([ \t]*)<th title="Derived from the recorded admission number">Admission Year</th>\s*\n[ \t]*<th>Enrollment Year</th>~';
    $l = preg_replace_callback($priorHeader,static fn($x) => $x[1]."<th>\n".$x[1]."    Academic Year\n".$x[1]."</th>",$l,1,$head);
    $l = preg_replace("~(?m)^[ \t]*".preg_quote($oldInclude,'~')."[ \t]*\n(?:[ \t]*\n)?~",'',$l,1,$row);
    $l = preg_replace_callback('~(@empty[\s\S]*?<td\s+colspan=")(12|13|14)(")~',static fn($x)=>$x[1].((int)$x[2]-1).$x[3],$l,1,$empty);
    if ($head!==1 || $row!==1 || $empty!==1) {
        fwrite(STDERR,"Previous admission-year column differs from expected; no changes written. Share index.blade.php.\n"); exit(1);
    }
}
$changes = [$routePath=>$r,$menuPath=>$m,$listPath=>$l];
foreach ($changes as $path=>$content) {
    if ($content === $normalized[$path]) continue;
    if (str_contains($raw[$path],"\r\n")) $content = str_replace("\n","\r\n",$content);
    if (file_put_contents($path,$content,LOCK_EX) === false) {
        fwrite(STDERR, "Write failed: $path. Review git diff and restore if necessary.\n"); exit(1);
    }
}
echo "Year-wise Student Report menu installed.\n";
