<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$loggedIn = function_exists('is_logged_in') ? is_logged_in() : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        paper: '#f8f4ea',
                        ink: '#1f2937',
                        accent: '#c2410c',
                        ocean: '#0f766e',
                        night: '#111827'
                    }
                }
            }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@10..48,500;10..48,700;10..48,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --paper: #f8f4ea;
            --ink: #1f2937;
            --accent: #c2410c;
            --ocean: #0f766e;
            --night: #111827;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 12% 18%, rgba(194, 65, 12, 0.22), transparent 28%),
                radial-gradient(circle at 85% 12%, rgba(15, 118, 110, 0.2), transparent 32%),
                linear-gradient(135deg, #f9f2df 0%, #fff8ee 45%, #f6f7fb 100%);
            min-height: 100vh;
        }

        h1,
        h2,
        h3,
        .font-display {
            font-family: 'Bricolage Grotesque', sans-serif;
            letter-spacing: -0.01em;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.72);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.55);
            box-shadow: 0 12px 32px rgba(17, 24, 39, 0.08);
        }

        .fade-slide {
            animation: fadeSlide 0.55s ease both;
        }

        @keyframes fadeSlide {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <header class="sticky top-0 z-30 border-b border-white/60 bg-white/65 backdrop-blur-lg">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <a href="index.php" class="flex items-center gap-3">
                <span class="font-display rounded-xl bg-night px-3 py-2 text-sm font-extrabold text-paper">RFID</span>
                <div>
                    <p class="font-display text-lg font-extrabold text-night">Smart Attendance</p>
                    <p class="text-xs text-slate-600">Fast, secure, and contactless logging</p>
                </div>
            </a>

            <?php if ($loggedIn): ?>
                <nav class="hidden items-center gap-2 text-sm font-semibold md:flex">
                    <a href="index.php" class="rounded-lg px-3 py-2 transition <?= $activePage === 'dashboard' ? 'bg-night text-paper' : 'text-slate-700 hover:bg-white/80' ?>">Dashboard</a>
                    <a href="students.php" class="rounded-lg px-3 py-2 transition <?= $activePage === 'students' ? 'bg-night text-paper' : 'text-slate-700 hover:bg-white/80' ?>">Students</a>
                    <a href="scan.php" class="rounded-lg px-3 py-2 transition <?= $activePage === 'scan' ? 'bg-night text-paper' : 'text-slate-700 hover:bg-white/80' ?>">Scanner Test</a>
                    <a href="attendance_records.php" class="rounded-lg px-3 py-2 transition <?= $activePage === 'attendance_records' ? 'bg-night text-paper' : 'text-slate-700 hover:bg-white/80' ?>">Attendance Records</a>
                    <a href="reports.php" class="rounded-lg px-3 py-2 transition <?= $activePage === 'reports' ? 'bg-night text-paper' : 'text-slate-700 hover:bg-white/80' ?>">Reports</a>
                    <a href="logout.php" class="rounded-lg bg-accent px-3 py-2 text-white transition hover:bg-orange-700">Logout</a>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
