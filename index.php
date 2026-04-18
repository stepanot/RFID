<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_auth();

$stats = get_dashboard_stats();
$recentScans = get_recent_scans(12);
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$pageScript = 'assets/js/dashboard.js';
include __DIR__ . '/includes/header.php';
?>
<section class="fade-slide space-y-6">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <article class="glass-card rounded-2xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active Students</p>
            <h2 class="mt-2 font-display text-4xl font-extrabold text-night"><?= e((string) $stats['active_students']) ?></h2>
            <p class="mt-2 text-sm text-slate-600">Registered RFID cards currently allowed to scan.</p>
        </article>

        <article class="glass-card rounded-2xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Checked In Today</p>
            <h2 class="mt-2 font-display text-4xl font-extrabold text-ocean"><?= e((string) $stats['present_today']) ?></h2>
            <p class="mt-2 text-sm text-slate-600">Attendance captured through RFID scanner.</p>
        </article>

        <article class="glass-card rounded-2xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Checked Out Today</p>
            <h2 class="mt-2 font-display text-4xl font-extrabold text-emerald-700"><?= e((string) $stats['checked_out_today']) ?></h2>
            <p class="mt-2 text-sm text-slate-600">Students with completed in/out attendance.</p>
        </article>

        <article class="glass-card rounded-2xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unknown or Denied</p>
            <h2 class="mt-2 font-display text-4xl font-extrabold text-accent"><?= e((string) $stats['unknown_scans_today']) ?></h2>
            <p class="mt-2 text-sm text-slate-600">Potential errors intercepted before bad data entry.</p>
        </article>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <article class="glass-card rounded-2xl p-6 lg:col-span-2">
            <h3 class="font-display text-2xl font-bold text-night">Quick Scan Test</h3>
            <p class="mt-1 text-sm text-slate-600">Use this form to simulate an RFID tap from the web panel.</p>

            <form id="quickScanForm" class="mt-5 space-y-4">
                <label class="block">
                    <span class="mb-1 block text-sm font-semibold text-slate-700">RFID UID (hex)</span>
                    <input
                        id="quickUid"
                        name="uid"
                        type="text"
                        required
                        maxlength="40"
                        placeholder="Example: A1B2C3D4"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 uppercase text-slate-800 outline-none transition focus:border-ocean focus:ring-2 focus:ring-teal-200"
                    >
                </label>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-ocean px-5 py-3 font-semibold text-white transition hover:bg-teal-700"
                >
                    Submit Scan
                </button>
            </form>

            <div id="quickScanResult" class="mt-4 rounded-xl border border-slate-200 bg-white/80 p-4 text-sm text-slate-700">
                Waiting for scan...
            </div>
        </article>

        <article class="glass-card rounded-2xl p-6 lg:col-span-3">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-display text-2xl font-bold text-night">Recent RFID Events</h3>
                <button
                    id="refreshScans"
                    type="button"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-slate-700 transition hover:bg-slate-50"
                >
                    Refresh
                </button>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-2 py-2">Time</th>
                            <th class="px-2 py-2">Student</th>
                            <th class="px-2 py-2">UID</th>
                            <th class="px-2 py-2">Result</th>
                            <th class="px-2 py-2">Note</th>
                        </tr>
                    </thead>
                    <tbody id="recentScansBody">
                        <?php foreach ($recentScans as $row): ?>
                            <tr class="border-b border-slate-100 text-slate-700">
                                <td class="px-2 py-2"><?= e((string) $row['scan_time']) ?></td>
                                <td class="px-2 py-2"><?= e((string) ($row['full_name'] ?? 'Unknown Card')) ?></td>
                                <td class="px-2 py-2 font-mono text-xs"><?= e((string) $row['normalized_uid']) ?></td>
                                <td class="px-2 py-2 font-semibold"><?= e((string) $row['scan_result']) ?></td>
                                <td class="px-2 py-2"><?= e((string) ($row['note'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </div>
</section>

<script>
    window.smartAttendanceConfig = {
        apiScan: 'api/scan',
        apiRecent: 'api/recent_scans.php',
        csrfToken: '<?= e(csrf_token()) ?>'
    };
</script>
<?php include __DIR__ . '/includes/footer.php';
