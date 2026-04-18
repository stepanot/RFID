<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_auth();

function safe_date(string $value, string $fallback): string
{
    $date = DateTime::createFromFormat('Y-m-d', $value);

    if ($date instanceof DateTime && $date->format('Y-m-d') === $value) {
        return $value;
    }

    return $fallback;
}

$today = date('Y-m-d');
$dailyDate = safe_date((string) ($_GET['daily_date'] ?? $today), $today);
$dailyRows = get_daily_attendance_summary($dailyDate, LATE_CUTOFF_TIME);
$dailyTotals = get_daily_attendance_totals($dailyRows);

$pageTitle = 'Attendance Records';
$activePage = 'attendance_records';
$pageScript = 'assets/js/reports.js';
include __DIR__ . '/includes/header.php';
?>
<section class="fade-slide space-y-6">
    <article class="glass-card rounded-2xl p-6" id="dailySummarySection">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl font-extrabold text-night">Attendance Records</h1>
                <p class="mt-1 text-sm text-slate-600">Daily records with automatic present, late, and absent tags using <?= e(LATE_CUTOFF_TIME) ?> cutoff.</p>
            </div>

            <form method="get" class="grid w-full gap-3 sm:w-auto sm:grid-cols-[1fr_auto]">
                <input type="date" name="daily_date" value="<?= e($dailyDate) ?>" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
                <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Load Daily View
                </button>
            </form>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white/80 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Active</p>
                <p class="mt-1 font-display text-3xl font-bold text-slate-800"><?= e((string) $dailyTotals['total']) ?></p>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Present</p>
                <p class="mt-1 font-display text-3xl font-bold text-emerald-800"><?= e((string) $dailyTotals['present']) ?></p>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Late</p>
                <p class="mt-1 font-display text-3xl font-bold text-amber-800"><?= e((string) $dailyTotals['late']) ?></p>
            </div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Absent</p>
                <p class="mt-1 font-display text-3xl font-bold text-rose-800"><?= e((string) $dailyTotals['absent']) ?></p>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <button
                id="downloadDailyPdf"
                type="button"
                data-date="<?= e($dailyDate) ?>"
                data-cutoff="<?= e(LATE_CUTOFF_TIME) ?>"
                data-total="<?= e((string) $dailyTotals['total']) ?>"
                data-present="<?= e((string) $dailyTotals['present']) ?>"
                data-late="<?= e((string) $dailyTotals['late']) ?>"
                data-absent="<?= e((string) $dailyTotals['absent']) ?>"
                class="inline-flex items-center rounded-xl bg-night px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-900"
            >
                Download Daily Summary PDF
            </button>
            <a href="reports.php?from=<?= e($dailyDate) ?>&to=<?= e($dailyDate) ?>" class="inline-flex items-center rounded-xl bg-ocean px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700">
                Open Date In Reports
            </a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table id="dailySummaryTable" class="min-w-full text-sm">
                <thead class="bg-slate-900 text-left text-xs uppercase tracking-wide text-slate-200">
                    <tr>
                        <th class="px-4 py-3">Student No</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Grade/Section</th>
                        <th class="px-4 py-3">Check In</th>
                        <th class="px-4 py-3">Check Out</th>
                        <th class="px-4 py-3">Minutes</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyRows as $row): ?>
                        <?php
                        $status = (string) ($row['attendance_tag'] ?? 'ABSENT');
                        $statusClass = 'bg-rose-100 text-rose-700';

                        if ($status === 'PRESENT') {
                            $statusClass = 'bg-emerald-100 text-emerald-700';
                        } elseif ($status === 'LATE') {
                            $statusClass = 'bg-amber-100 text-amber-700';
                        }
                        ?>
                        <tr class="border-b border-slate-100 bg-white/70 text-slate-700" data-export-row="1">
                            <td class="px-4 py-3 font-semibold"><?= e((string) $row['student_no']) ?></td>
                            <td class="px-4 py-3"><?= e((string) $row['full_name']) ?></td>
                            <td class="px-4 py-3"><?= e((string) $row['grade_level']) ?> - <?= e((string) $row['section_name']) ?></td>
                            <td class="px-4 py-3"><?= e((string) ($row['check_in'] ?? '')) ?></td>
                            <td class="px-4 py-3"><?= e((string) ($row['check_out'] ?? '')) ?></td>
                            <td class="px-4 py-3"><?= e((string) ($row['minutes_in_school'] ?? '')) ?></td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold <?= e($statusClass) ?>"><?= e($status) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($dailyRows) === 0): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">No students found for daily attendance records.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<?php include __DIR__ . '/includes/footer.php';
