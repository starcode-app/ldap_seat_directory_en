<?php
function room_component_type($type_raw)
{
    $type = preg_replace('/[^a-z_]/', '', (string)$type_raw);
    if ($type === '') {
        $type = 'label';
    }
    if ($type === 'window') {
        $type = 'window_single';
    }
    $allowed = ['wall','door','door_left','window','window_single','window_double','pillar','stairs','elevator','toilet','fire','camera','label'];
    return in_array($type, $allowed, true) ? $type : 'label';
}

function room_component_config($type_raw)
{
    static $cache = [];
    $type = room_component_type($type_raw);
    if (!isset($cache[$type])) {
        $path = __DIR__ . '/components/' . $type . '.php';
        $cache[$type] = file_exists($path) ? require $path : require __DIR__ . '/components/label.php';
    }
    return $cache[$type];
}

function room_item_svg_icon($type_raw)
{
    $config = room_component_config($type_raw);
    $svg = trim((string)($config['svg'] ?? ''));
    if ($svg === '') {
        return '';
    }
    if (stripos($svg, '<svg') === 0) {
        return preg_replace('/<svg\s+/i', '<svg class="room_svg_icon" ', $svg, 1);
    }
    return '<svg class="room_svg_icon" viewBox="0 0 100 100" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="square" stroke-linejoin="miter">' . $svg . '</g></svg>';
}

function room_preview_svg_icon($type_raw)
{
    return str_replace('room_svg_icon', 'room_preview_svg', room_item_svg_icon($type_raw));
}

function room_item_z_index($type_raw)
{
    $config = room_component_config($type_raw);
    return (int)($config['z_index'] ?? 40);
}

function room_preview_z_index($type_raw)
{
    return room_item_z_index($type_raw);
}

function room_preview_html($layer, $items)
{
    if (($layer['layer_type'] ?? '') !== 'room' || empty($items)) {
        return '';
    }
    $html = '<div class="room_preview">';
    foreach ($items as $item) {
        $type = room_component_type($item['item_type'] ?? 'label');
        $left = max(0, (int)($item['x'] ?? 0));
        $top = max(0, (int)($item['y'] ?? 0));
        $width = max(1, (int)($item['width'] ?? 15));
        $height = max(1, (int)($item['height'] ?? 15));
        $rotate = (int)($item['rotate'] ?? 0);
        if (!in_array($rotate, [0,90,180,270], true)) {
            $rotate = 0;
        }
        $z = room_preview_z_index($type);
        $html .= '<div class="room_preview_item plan_preview plan_' . htmlspecialchars($type) . '" style="left:' . $left . 'px;top:' . $top . 'px;width:' . $width . 'px;height:' . $height . 'px;z-index:' . $z . ';transform:rotate(' . $rotate . 'deg);">';
        $html .= '<div class="room_preview_symbol">' . room_preview_svg_icon($type) . '</div>';
        if ($type === 'label' && trim((string)($item['text'] ?? '')) !== '') {
            $html .= '<div class="room_preview_text">' . htmlspecialchars($item['text']) . '</div>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';
    return $html;
}
