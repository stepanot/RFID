<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!csrf_check($token)) {
        flash_set('students', 'Session validation failed. Try again.', 'error');
        redirect_to('students.php');
    }

    if ($action === 'create_student') {
        $error = '';

        if (create_student($_POST, $error)) {
            flash_set('students', 'Student registered successfully.', 'success');
        } else {
            flash_set('students', $error !== '' ? $error : 'Could not register student.', 'error');
        }

        redirect_to('students.php');
    }

    if ($action === 'toggle_status') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $newStatus = (int) ($_POST['new_status'] ?? 0);

        if ($studentId > 0 && set_student_active_status($studentId, $newStatus)) {
            flash_set('students', 'Student status updated.', 'success');
        } else {
            flash_set('students', 'Unable to update student status.', 'error');
        }

        redirect_to('students.php');
    }
}

$flash = flash_get('students');
$students = get_all_students();
$pageTitle = 'Students';
$activePage = 'students';
include __DIR__ . '/includes/header.php';
?>
<section class="fade-slide space-y-6">
    <article class="glass-card rounded-2xl p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl font-extrabold text-night">RFID Student Registry</h1>
                <p class="mt-1 text-sm text-slate-600">Register cards once, then attendance is captured in seconds.</p>
            </div>
            <a href="scan.php" class="rounded-xl bg-night px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-900">Open Scanner Test</a>
        </div>

        <?php if ($flash): ?>
            <div class="mt-4 rounded-xl px-4 py-3 text-sm <?= $flash['type'] === 'success' ? 'border border-emerald-300 bg-emerald-50 text-emerald-700' : 'border border-red-300 bg-red-50 text-red-700' ?>">
                <?= e((string) $flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <input type="hidden" name="action" value="create_student">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Student No.</span>
                <input type="text" name="student_no" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <label class="block md:col-span-2">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Full Name</span>
                <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Grade</span>
                <input type="text" name="grade_level" required placeholder="Grade 10" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Section</span>
                <input type="text" name="section_name" required placeholder="Einstein" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <label class="block md:col-span-2 xl:col-span-4">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">RFID UID (hex)</span>
                <input type="text" name="rfid_uid" required maxlength="40" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm uppercase outline-none focus:border-ocean focus:ring-2 focus:ring-teal-200">
            </label>

            <div class="flex items-end">
                <button type="submit" class="w-full rounded-xl bg-ocean px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">Register Student</button>
            </div>
        </form>
    </article>

    <article class="glass-card overflow-hidden rounded-2xl p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-900 text-left text-xs uppercase tracking-wide text-slate-200">
                    <tr>
                        <th class="px-4 py-3">Student No.</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Grade/Section</th>
                        <th class="px-4 py-3">RFID UID</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr class="border-b border-slate-100 bg-white/70 text-slate-700">
                            <td class="px-4 py-3 font-semibold"><?= e((string) $student['student_no']) ?></td>
                            <td class="px-4 py-3"><?= e((string) $student['full_name']) ?></td>
                            <td class="px-4 py-3"><?= e((string) $student['grade_level']) ?> - <?= e((string) $student['section_name']) ?></td>
                            <td class="px-4 py-3 font-mono text-xs"><?= e((string) $student['rfid_uid']) ?></td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold <?= (int) $student['is_active'] === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                                    <?= (int) $student['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" class="inline">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="student_id" value="<?= e((string) $student['id']) ?>">
                                    <input type="hidden" name="new_status" value="<?= (int) $student['is_active'] === 1 ? '0' : '1' ?>">
                                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                        <?= (int) $student['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($students) === 0): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">No students registered yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>
<?php include __DIR__ . '/includes/footer.php';
