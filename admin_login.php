<?php
require_once __DIR__ . '/config.php';

$err_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = trim($_POST['account'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (check_admin_login($account, $password)) {
        $_SESSION['is_admin'] = true;
        header('Location: index_a_d_min.php');
        exit;
    }

    $err_msg = 'Account或Password錯誤';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>管理Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#f6f8fb] flex items-center justify-center text-slate-800">
    <form method="post" class="w-full max-w-sm bg-white rounded-2xl shadow-sm border border-sky-100 p-6 space-y-4">
        <div>
            <div class="text-2xl font-bold">管理Login</div>
            <div class="text-sm text-slate-500 mt-1">Directory Manager後台</div>
        </div>

        <?php if ($err_msg !== ''): ?>
            <div class="rounded-xl border border-red-200 bg-red-50 text-red-700 px-3 py-2 text-sm"><?= htmlspecialchars($err_msg) ?></div>
        <?php endif; ?>

        <label class="block text-sm font-bold">Account
            <input name="account" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2" autocomplete="username">
        </label>

        <label class="block text-sm font-bold">Password
            <input type="password" name="password" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2" autocomplete="current-password">
        </label>

        <button class="w-full rounded-xl bg-sky-600 text-white py-2 font-bold">Login</button>
    </form>
</body>
</html>
