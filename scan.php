<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_auth();

$pageTitle = 'Scanner Test';
$activePage = 'scan';
$pageScript = 'assets/js/scan.js';
include __DIR__ . '/includes/header.php';
?>
<section class="fade-slide grid gap-6 lg:grid-cols-5">
    <article class="glass-card rounded-2xl p-6 lg:col-span-3">
        <h1 class="font-display text-3xl font-extrabold text-night">RFID Scanner Simulation</h1>
        <p class="mt-2 text-sm text-slate-600">Test your backend capture flow before deploying the physical scanner.</p>

        <form id="scannerSimulatorForm" class="mt-6 space-y-4">
            <label class="block">
                <span class="mb-1 block text-sm font-semibold text-slate-700">RFID UID</span>
                <input
                    id="simUid"
                    type="text"
                    required
                    maxlength="40"
                    autofocus
                    placeholder="Tap card value, e.g. A1B2C3D4"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-lg uppercase tracking-wider outline-none transition focus:border-ocean focus:ring-2 focus:ring-teal-200"
                >
            </label>

            <button
                type="submit"
                class="rounded-xl bg-ocean px-5 py-3 font-semibold text-white transition hover:bg-teal-700"
            >
                Send Simulated Scan
            </button>
        </form>

        <div id="scanResultPanel" class="mt-5 rounded-xl border border-slate-200 bg-white/80 p-4 text-sm text-slate-700">
            Waiting for input...
        </div>

        <div class="mt-6 rounded-2xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900">
            <h2 class="font-display text-xl font-bold">ESP32 Endpoint Compatibility</h2>
            <p class="mt-2">This system accepts <strong>POST JSON</strong> at <code class="rounded bg-white px-2 py-0.5">/api/scan</code> so your current sketch can send scans without firmware edits.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li><strong>ESP32 payload (supported):</strong> <code class="rounded bg-white px-2 py-0.5">rfid</code>, <code class="rounded bg-white px-2 py-0.5">timestamp</code>, <code class="rounded bg-white px-2 py-0.5">status</code>, <code class="rounded bg-white px-2 py-0.5">minutes_late</code>, <code class="rounded bg-white px-2 py-0.5">subject</code>, <code class="rounded bg-white px-2 py-0.5">student_name</code></li>
                <li><strong>Web/API payload (also supported):</strong> <code class="rounded bg-white px-2 py-0.5">uid</code>, optional <code class="rounded bg-white px-2 py-0.5">device_token</code>, optional <code class="rounded bg-white px-2 py-0.5">source</code></li>
                <li><strong>Private LAN mode:</strong> ESP32 payloads can be accepted without device token when <code class="rounded bg-white px-2 py-0.5">ALLOW_PRIVATE_ESP32_NO_TOKEN</code> is enabled in <code class="rounded bg-white px-2 py-0.5">config/app.php</code></li>
            </ul>
        </div>
    </article>

    <article class="glass-card rounded-2xl p-6 lg:col-span-2">
        <h2 class="font-display text-2xl font-bold text-night">Latest Results</h2>
        <p class="mt-1 text-sm text-slate-600">Newest scan appears on top.</p>

        <div id="scanHistory" class="mt-4 space-y-3">
            <div class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-sm text-slate-500">No scans yet.</div>
        </div>
    </article>
</section>

<script>
    window.smartAttendanceConfig = {
        apiScan: 'api/scan',
        csrfToken: '<?= e(csrf_token()) ?>'
    };
</script>
<?php include __DIR__ . '/includes/footer.php';
