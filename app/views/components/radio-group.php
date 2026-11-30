<?php
/**
 * Radio group in three looks.
 * @var array $p name, label, options, value, variant ('list' | 'segmented' | 'cards'), inline, block, compact, required, help, span
 *   options: ['value' => 'Label'] or ['value' => ['label' => …, 'icon' => …, 'desc' => …, 'tone' => …]]
 */
$name = $p['name'];
$variant = $p['variant'] ?? 'list';
$value = (string) old($name, $p['value'] ?? '');
$base = field_id($p);
$items = '';
$i = 0;
foreach ($p['options'] as $val => $opt) {
    $i++;
    $o = is_array($opt) ? $opt : ['label' => $opt];
    $checked = (string) $val === $value ? ' checked' : '';
    $input = '<input type="radio" name="' . e($name) . '" value="' . e($val) . '" id="' . e($base . '-' . $i) . '"' . $checked . (!empty($p['required']) ? ' required' : '');
    if ($variant === 'segmented') {
        $items .= '<label>' . $input . '><span' . (!empty($o['tone']) ? ' data-tone="' . e($o['tone']) . '"' : '') . '>'
            . (!empty($o['icon']) ? icon($o['icon']) : '') . (!empty($o['tone']) ? '<i class="dot"></i>' : '') . e($o['label']) . '</span></label>';
    } elseif ($variant === 'cards') {
        $items .= '<label class="radio-card">' . $input . '><span class="radio-card-body">'
            . (!empty($o['icon']) ? '<span class="radio-card-icon">' . icon($o['icon']) . '</span>' : '')
            . '<span><span class="radio-card-title">' . e($o['label']) . '</span>'
            . (!empty($o['desc']) ? '<span class="radio-card-desc">' . e($o['desc']) . '</span>' : '') . '</span>'
            . '<span class="radio-card-tick">' . icon('check') . '</span></span></label>';
    } else {
        $items .= '<label class="choice">' . str_replace('<input ', '<input class="radio-input" ', $input) . '><span>' . e($o['label'])
            . (!empty($o['desc']) ? '<small>' . e($o['desc']) . '</small>' : '') . '</span></label>';
    }
}
$control = match ($variant) {
    'segmented' => '<div class="segmented' . (!empty($p['block']) ? ' is-block' : '') . '" role="radiogroup">' . $items . '</div>',
    'cards'     => '<div class="radio-cards' . (!empty($p['compact']) ? ' is-compact' : '') . '" role="radiogroup">' . $items . '</div>',
    default     => '<div class="choice-list' . (!empty($p['inline']) ? ' is-inline' : '') . '" role="radiogroup">' . $items . '</div>',
};
// Labels for radio groups point at the group, not a single input
$p['id'] = $base . '-1';
echo field_wrap($p, $control);
