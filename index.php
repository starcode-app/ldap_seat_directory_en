<?php require_once __DIR__ . '/config.php'; $_SESSION['is_admin'] = false; init_schema(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Directory Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/konva@9/konva.min.js"></script>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="bg-[#f6f8fb] text-slate-800 overflow-hidden">
    <div class="h-screen overflow-hidden flex flex-col">
        <header class="bg-white/95 backdrop-blur border-b border-sky-100 sticky top-0 z-40 shadow-sm">
            <div class="w-full px-3 py-2 flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold tracking-tight text-slate-800">Directory Manager</div>
                    <div class="text-xs text-slate-500">Directory / Floor Plan</div>
                </div>
                <nav class="flex gap-2 text-sm">
                    <button class="nav_btn px-3 py-2 rounded-xl bg-sky-600 text-white shadow-sm" data-page="pages/01_contact/contact_cards_user.php">Directory</button>
                    <button class="nav_btn px-3 py-2 rounded-xl bg-white border border-sky-100 text-slate-700" data-page="pages/02_floor_view/floor_view.php">Floor Plan</button>
                </nav>
            </div>
        </header>

        <main id="page_content" class="w-full p-3 flex-1 min-h-0 overflow-hidden">
            <section id="page_contact_cards" class="page_box h-full min-h-0"></section>
            <section id="page_floor_view" class="page_box hidden h-full min-h-0"></section>
        </main>
    </div>

    <div id="modal_mask" class="fixed inset-0 bg-black/40 hidden z-50"></div>
    <div id="modal_box" class="fixed inset-0 hidden z-50 items-center justify-center p-3">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-auto">
            <div class="flex justify-between items-center border-b px-4 py-2">
                <div id="modal_title" class="font-bold text-base">資料</div>
                <button id="modal_close" class="text-2xl leading-none text-slate-400">×</button>
            </div>
            <div id="modal_content" class="p-4"></div>
        </div>
    </div>

    <script src="assets/app_user.js"></script>
</body>
</html>
