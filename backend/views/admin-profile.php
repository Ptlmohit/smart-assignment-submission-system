<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: ../../frontend/index.html");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, "SELECT name, email FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$admin_name = $user['name'] ?? $_SESSION['user_name'];
$admin_email = $user['email'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | SASS Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass-nav { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(226, 232, 240, 0.8); }
        .sidebar-transition { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .active-link { background: #f8fafc; color: #0f172a; border-right: 4px solid #0f172a; }
        @media (max-width: 1024px) { .sidebar-hidden { transform: translateX(-100%); } }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 overflow-x-hidden">

<nav class="glass-nav fixed w-full top-0 z-50">
    <div class="flex justify-between items-center px-6 py-4">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden p-2 hover:bg-slate-100 rounded-lg transition"><i data-lucide="menu" class="w-6 h-6"></i></button>
            <div class="flex items-center gap-2">
                <div class="bg-slate-900 p-1.5 rounded-lg shadow-lg">
                    <i data-lucide="shield-check" class="text-white w-5 h-5"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">SASS Admin</h1>
            </div>
        </div>
        <div class="flex items-center gap-4 text-sm font-bold">
            <span class="hidden md:inline text-slate-400 uppercase tracking-widest text-[10px]">Superuser: <?php echo htmlspecialchars($admin_name); ?></span>
            <a href="../auth/logout.php" class="bg-rose-50 text-rose-600 px-4 py-2 rounded-xl border border-rose-100 hover:bg-rose-100 transition"><i data-lucide="log-out" class="w-4 h-4 inline mr-1"></i> Logout</a>
        </div>
    </div>
</nav>

<aside id="sidebar" class="sidebar-transition fixed top-0 left-0 w-72 h-full bg-white border-r border-slate-100 z-40 pt-20 sidebar-hidden lg:translate-x-0">
    <div class="px-4 py-8 space-y-2">
        <a href="admin-dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-slate-50 rounded-xl font-medium transition group"><i data-lucide="layout-grid" class="w-5 h-5"></i> System Overview</a>
        <a href="manage-users.php" class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-slate-50 rounded-xl font-medium transition group"><i data-lucide="users" class="w-5 h-5"></i> User Management</a>
        <a href="all-assignments.php" class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-slate-50 rounded-xl font-medium transition group"><i data-lucide="file-text" class="w-5 h-5"></i> Global Assignments</a>
        <div class="pt-8 pb-4 px-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Configurations</div>
        <a href="system-logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-slate-50 rounded-xl font-medium transition group"><i data-lucide="activity" class="w-5 h-5"></i> Activity Logs</a>
        <a href="admin-profile.php" class="active-link flex items-center gap-3 px-4 py-3 rounded-xl font-semibold transition group"><i data-lucide="user-cog" class="w-5 h-5"></i> My Profile</a>
    </div>
</aside>

<main class="lg:ml-72 pt-24 px-4 lg:px-8 pb-12">
    <div class="mb-8">
        <h2 class="text-3xl font-extrabold text-slate-800 tracking-tight">My Profile</h2>
        <p class="text-slate-500 mt-1">Update your display name or change your password.</p>
    </div>

    <div class="max-w-2xl bg-white p-8 rounded-3xl border border-slate-100 shadow-sm">
        <h4 class="text-lg font-bold mb-6 flex items-center gap-2">
            <i data-lucide="shield" class="w-5 h-5 text-slate-700"></i> Account Security
        </h4>

        <form id="profileForm" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-2">
                    <label for="name" class="text-xs font-bold text-slate-400 uppercase tracking-widest pl-1">Display Name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($admin_name); ?>" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-slate-400 outline-none transition text-sm font-medium">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-400 uppercase tracking-widest pl-1">Registered Email</label>
                    <input type="email" value="<?php echo htmlspecialchars($admin_email); ?>" readonly class="w-full px-4 py-3 bg-slate-100 border border-slate-200 rounded-2xl cursor-not-allowed text-sm text-slate-400 font-medium outline-none">
                </div>
            </div>

            <div class="space-y-3 pt-4 border-t border-slate-50">
                <label class="text-xs font-bold text-slate-700 uppercase tracking-widest pl-1">Change Password <span class="text-slate-400 normal-case font-medium">(leave blank to keep the current one)</span></label>
                <input type="password" name="current_password" id="currentPass" autocomplete="current-password" placeholder="Current Password" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-slate-400 outline-none transition text-sm">
                <input type="password" name="new_password" id="newPass" autocomplete="new-password" placeholder="New Password" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-slate-400 outline-none transition text-sm">
                <input type="password" id="confirmPass" autocomplete="new-password" placeholder="Confirm New Password" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-2 focus:ring-slate-400 outline-none transition text-sm">
                <p class="text-xs text-slate-400 pl-1">At least 8 characters, with one uppercase letter and one number.</p>
            </div>

            <p id="formMsg" role="alert" class="hidden text-sm rounded-xl p-3"></p>

            <div class="pt-2">
                <button type="submit" id="saveBtn" class="bg-slate-900 text-white px-8 py-3 rounded-2xl font-bold hover:bg-slate-700 transition shadow-lg text-sm flex items-center gap-2 disabled:opacity-60">
                    <i data-lucide="save" class="w-4 h-4"></i> Save Settings
                </button>
            </div>
        </form>
    </div>
</main>

<div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-30 hidden lg:hidden"></div>

<script>
    if (window.lucide) lucide.createIcons();

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('sidebar-hidden');
        document.getElementById('overlay').classList.toggle('hidden');
    }

    function showMsg(text, ok) {
        const box = document.getElementById('formMsg');
        box.textContent = text;
        box.className = 'text-sm rounded-xl p-3 ' + (ok ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700');
    }

    document.getElementById('profileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const current = document.getElementById('currentPass').value;
        const next = document.getElementById('newPass').value;
        const confirm = document.getElementById('confirmPass').value;

        if (current || next || confirm) {
            if (!current || !next) return showMsg('To change your password, fill in the current and the new password.', false);
            if (next !== confirm) return showMsg('The new password and its confirmation do not match.', false);
            if (!/^(?=.*[A-Z])(?=.*\d).{8,}$/.test(next)) {
                return showMsg('New password must be at least 8 characters long and include one uppercase letter and one number.', false);
            }
        }

        const btn = document.getElementById('saveBtn');
        btn.disabled = true;
        try {
            const response = await fetch('../auth/update-profile.php', { method: 'POST', body: new FormData(e.target) });
            const result = (await response.text()).trim();
            if (response.ok && result === 'success') {
                showMsg('Profile updated successfully.', true);
                document.getElementById('currentPass').value = '';
                document.getElementById('newPass').value = '';
                document.getElementById('confirmPass').value = '';
            } else {
                showMsg(result || 'Could not save your changes.', false);
            }
        } catch (err) {
            showMsg('Could not reach the server. Make sure Apache is running.', false);
        } finally {
            btn.disabled = false;
        }
    });
</script>
</body>
</html>
