<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_to('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!csrf_check(is_string($token) ? $token : '')) {
        $error = 'Session validation failed. Refresh the page and try again.';
    } else {
        $username = (string) ($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if (login_admin($username, $password)) {
            redirect_to('index.php');
        }

        $error = 'Invalid username or password.';
    }
}

$pageTitle = 'Admin Login';
$activePage = '';
include __DIR__ . '/includes/header.php';
?>
<section class="mx-auto mt-8 max-w-md fade-slide">
    <div class="glass-card rounded-3xl p-8">
        <h1 class="font-display text-3xl font-extrabold text-night">Admin Access</h1>
        <p class="mt-2 text-sm text-slate-600">Securely manage attendance records and RFID registrations.</p>

        <?php if ($error !== ''): ?>
            <div class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="mt-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label class="block">
                <span class="mb-1 block text-sm font-semibold text-slate-700">Username</span>
                <input
                    type="text"
                    name="username"
                    required
                    autocomplete="username"
                    class="w-full rounded-xl border border-slate-300 bg-white/90 px-4 py-2.5 text-slate-800 outline-none transition focus:border-ocean focus:ring-2 focus:ring-teal-200"
                >
            </label>

            <label class="block">
                <span class="mb-1 block text-sm font-semibold text-slate-700">Password</span>
                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 bg-white/90 px-4 py-2.5 text-slate-800 outline-none transition focus:border-ocean focus:ring-2 focus:ring-teal-200"
                >
            </label>

            <button
                type="submit"
                class="w-full rounded-xl bg-night px-5 py-3 font-semibold text-white transition hover:bg-slate-900"
            >
                Sign In
            </button>
        </form>

        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
            Default access: username <strong>admin</strong>, password <strong>smart2026!</strong>. Change this in config/app.php before production use.
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php';
