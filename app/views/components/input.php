<?php
/** @var array $p  name, label, type, value, placeholder, icon, help, required, span, prefix, suffix, counter, maxlength */
$id = field_id($p);
$type = $p['type'] ?? 'text';
$value = old($p['name'], $p['value'] ?? '');
$input = '<input type="' . e($type) . '" class="input' . (!empty($p['size']) ? ' input-' . e($p['size']) : '') . '" value="' . e($value) . '" ' . control_attrs($p, $id) . '>';

if (!empty($p['icon'])) {
    $input = '<div class="input-wrap">' . icon($p['icon']) . $input . '</div>';
} elseif (!empty($p['prefix']) || !empty($p['suffix'])) {
    $input = '<div class="input-group">'
        . (!empty($p['prefix']) ? '<span class="input-addon">' . e($p['prefix']) . '</span>' : '')
        . $input
        . (!empty($p['suffix']) ? '<span class="input-addon">' . e($p['suffix']) . '</span>' : '')
        . '</div>';
}
echo field_wrap($p, $input);
