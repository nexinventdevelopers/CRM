<?php
/**
 * Custom select (progressively enhanced native <select>).
 * @var array $p  name, label, options, value, placeholder, required, searchable, clearable, multiple, size, help, span
 *   options: ['value' => 'Label'] or ['value' => ['label' => 'Label', 'color' => '#hex', 'meta' => 'small text']]
 *            or grouped: ['Group name' => ['value' => 'Label', …]]  (set 'grouped' => true)
 */
$id = field_id($p);
$multiple = !empty($p['multiple']);
$value = old(rtrim($p['name'], '[]'), $p['value'] ?? ($multiple ? [] : ''));
$selected = array_map('strval', (array) $value);

$renderOption = function ($val, $opt) use ($selected): string {
    $label = is_array($opt) ? $opt['label'] : $opt;
    $attrs = in_array((string) $val, $selected, true) ? ' selected' : '';
    if (is_array($opt)) {
        if (!empty($opt['color'])) $attrs .= ' data-color="' . e($opt['color']) . '"';
        if (!empty($opt['meta'])) $attrs .= ' data-meta="' . e($opt['meta']) . '"';
        if (!empty($opt['disabled'])) $attrs .= ' disabled';
    }
    return '<option value="' . e($val) . '"' . $attrs . '>' . e($label) . '</option>';
};

$opts = '';
if (!$multiple && array_key_exists('placeholder', $p)) {
    $opts .= '<option value="">' . e($p['placeholder']) . '</option>';
}
foreach ($p['options'] ?? [] as $val => $opt) {
    if (!empty($p['grouped'])) {
        $opts .= '<optgroup label="' . e($val) . '">';
        foreach ($opt as $v => $o) $opts .= $renderOption($v, $o);
        $opts .= '</optgroup>';
    } else {
        $opts .= $renderOption($val, $opt);
    }
}

$wrapAttrs = 'class="select' . (!empty($p['size']) ? ' select-' . e($p['size']) : '') . '" data-select'
    . (!empty($p['searchable']) ? ' data-searchable' : '')
    . (!empty($p['clearable']) ? ' data-clearable' : '');
$control = '<div ' . $wrapAttrs . '><select class="select-native"' . ($multiple ? ' multiple' : '') . ' ' . control_attrs($p, $id) . '>' . $opts . '</select></div>';

echo empty($p['bare']) ? field_wrap($p, $control) : $control;
