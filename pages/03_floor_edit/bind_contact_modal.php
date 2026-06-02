<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();
$object_id = (int)post('object_id');
$q = post('q');
$stmt = db()->prepare('SELECT * FROM floor_objects WHERE id = ? LIMIT 1');
$stmt->execute([$object_id]);
$obj = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$obj) { echo '<div class="rounded-xl bg-red-50 text-red-700 border border-red-200 px-4 py-3 text-sm">找不到座位卡</div>'; exit; }
$key = '%' . $q . '%';
$stmt = db()->prepare('SELECT lc.*, fo.id AS bind_object_id FROM ldap_contacts lc LEFT JOIN floor_objects fo ON fo.ldap_dn = lc.ldap_dn AND fo.object_type = "seat" WHERE lc.is_hidden = 0 AND (lc.cn LIKE ? OR lc.uid LIKE ? OR lc.telephone_number LIKE ? OR lc.department LIKE ?) ORDER BY lc.department, lc.cn LIMIT 80');
$stmt->execute([$key,$key,$key,$key]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="space-y-3">
    <input type="hidden" id="bind_object_id" value="<?= $object_id ?>">
    <div class="flex gap-2">
        <input id="bind_contact_q" class="flex-1 border rounded-xl px-3 py-2" placeholder="SearchName / Account / Extension / Department" value="<?= htmlspecialchars($q) ?>">
        <button id="bind_contact_search_btn" class="px-3 py-2 rounded-xl bg-slate-900 text-white">Search</button>
    </div>
    <div class="max-h-[60vh] overflow-auto space-y-2">
        <button class="bind_contact_pick w-full text-left rounded-xl border px-3 py-2 hover:bg-slate-50" data-dn="">
            <div class="font-bold">空位 / 解除綁定</div>
        </button>
        <?php foreach ($contacts as $c): ?>
        <?php $is_current = $obj['ldap_dn'] === $c['ldap_dn']; $is_bound = !empty($c['bind_object_id']) && !$is_current; ?>
        <button class="bind_contact_pick w-full text-left rounded-xl border px-3 py-2 hover:bg-slate-50 <?= $is_current ? 'ring-2 ring-blue-200' : '' ?>" data-dn="<?= htmlspecialchars($c['ldap_dn'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <div class="font-bold"><?= htmlspecialchars($c['cn'] ?: 'Unnamed') ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars(trim(($c['telephone_number'] ?? '') . ' ' . ($c['department'] ?? ''))) ?></div>
                </div>
                <?php if ($is_current): ?>
                    <span class="text-xs rounded-full bg-blue-50 text-blue-700 px-2 py-1">目前</span>
                <?php elseif ($is_bound): ?>
                    <span class="text-xs rounded-full bg-amber-50 text-amber-700 px-2 py-1">已配置</span>
                <?php endif; ?>
            </div>
        </button>
        <?php endforeach; ?>
    </div>
    <div id="bind_contact_status" class="hidden rounded-xl border px-4 py-3 text-sm"></div>
</div>
