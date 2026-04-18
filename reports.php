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
$fromDate = safe_date((string) ($_GET['from'] ?? $today), $today);
$toDate = safe_date((string) ($_GET['to'] ?? $today), $today);
$search = trim((string) ($_GET['q'] ?? ''));

if ($fromDate > $toDate) {
    $temp = $fromDate;
    $fromDate = $toDate;
    $toDate = $temp;
}

$rows = get_attendance_report($fromDate, $toDate, $search, LATE_CUTOFF_TIME);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance-report-' . $fromDate . '-to-' . $toDate . '.csv"');

    $output = fopen('php://output', 'w');

    if ($output !== false) {
        fputcsv($output, ['Date', 'Student No', 'Name', 'Grade', 'Section', 'Check In', 'Check Out', 'Minutes in School', 'Status']);

        foreach ($rows as $row) {
            fputcsv($output, [
                $row['attendance_date'],
                $row['student_no'],
                $row['full_name'],
                $row['grade_level'],
                $row['section_name'],
                $row['check_in'],
                $row['check_out'],
                $row['minutes_in_school'],
                $row['attendance_tag'],
            ]);
        }

        fclose($output);
    }

    exit;
}

$pageTitle = 'Reports';
$activePage = 'reports';
include __DIR__ . '/includes/header.php';
?>
<section class="fade-slide space-y-6">
    <article class="glass-card rounded-2xl p-6">
        <h1 class="font-display text-3xl font-extrabold text-night">Attendance Reports</h1>
        <p class="mt-1 text-sm text-slate-600">Filter by date and export secure digital attendance logs.</p>

        <form method="get" class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">From</span>
                <input type="date" name="from" value="<?= e($fromDate) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">To</span>
                <input type="date" name="to" value="<?= e($toDate) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <label class="block md:col-span-2">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search Name / Student No / Section</span>
                <input type="text" name="q" value="<?= e($search) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full rounded-xl bg-night px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-900">Apply Filters</button>
            </div>
        </form>

        <div class="mt-4">
            <a
                href="reports.php?from=<?= e($fromDate) ?>&to=<?= e($toDate) ?>&q=<?= urlencode($search) ?>&export=csv"
                class="inline-flex items-center rounded-xl bg-ocean px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700"
            >
                Export CSV
            </a>
        </div>
    </article>

    <article class="glass-card overflow-hidden rounded-2xl p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-900 text-left text-xs uppercase tracking-wide text-slate-200">
                    <tr>
                        <th class="px-4 py-3">Date</th>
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
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $status = (string) ($row['attendance_tag'] ?? 'PRESENT');
                        $statusClass = 'bg-emerald-100 text-emerald-700';

                        if ($status === 'LATE') {
                            $statusClass = 'bg-amber-100 text-amber-700';
                        } elseif ($status === 'ABSENT') {
                            $statusClass = 'bg-rose-100 text-rose-700';
                        }
                        ?>
                        <tr class="border-b border-slate-100 bg-white/70 text-slate-700">
                            <td class="px-4 py-3"><?= e((string) $row['attendance_date']) ?></td>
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

                    <?php if (count($rows) === 0): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">No attendance records found for the selected filter.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>
<?php include __DIR__ . '/includes/footer.php';
