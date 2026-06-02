<?php require_once __DIR__ . '/../../config.php'; init_schema();
$is_admin = is_admin();
$object_id = (int)post('object_id');
$stmt = db()->prepare('SELECT fo.*, lc.cn, lc.mail, lc.telephone_number, lc.department, lc.title, lc.is_hidden, pcl.line_codes FROM floor_objects fo LEFT JOIN ldap_contacts lc ON lc.ldap_dn = fo.ldap_dn LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE fo.id = ?');
$stmt->execute([$object_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { echo '找不到資料'; exit; }
?>
<div class="space-y-2 text-sm">
    <?php if ($row['object_type'] === 'seat'): ?>
        <?php $is_hidden_contact = (int)($row['is_hidden'] ?? 0) === 1; ?>
        <div class="text-xl font-bold"><?= $is_hidden_contact ? 'Hidden' : htmlspecialchars($row['cn'] ?: '空位') ?></div>
        <?php if (!$is_hidden_contact): ?>
        <div>Extension：<?= htmlspecialchars(format_extension_with_line($row['telephone_number'], $is_admin ? ($row['line_codes'] ?? '') : '')) ?></div>
        <?php endif; ?>
        <?php if (trim((string)$row['text']) !== ''): ?>
        <div>Note：<?= htmlspecialchars($row['text']) ?></div>
        <?php endif; ?>
        <?php if (!$is_hidden_contact): ?>
        <div>Email：<?= htmlspecialchars($row['mail']) ?></div>
        <div>Department：<?= htmlspecialchars($row['department']) ?></div>
        <div>Title：<?= htmlspecialchars($row['title']) ?></div>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-xl font-bold"><?= htmlspecialchars($row['text']) ?></div>
        <div>Type：<?= htmlspecialchars($row['object_type']) ?></div>
    <?php endif; ?>
</div>
