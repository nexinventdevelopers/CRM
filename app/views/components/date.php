<?php
/** Custom date / datetime picker. @var array $p name, label, value, time (bool), required, help, span */
$id = field_id($p);
$withTime = !empty($p['time']);
$value = old($p['name'], $p['value'] ?? '');
if ($value) {
    $value = $withTime ? date('Y-m-d\TH:i', strtotime($value)) : date('Y-m-d', strtotime($value));
}
$control = '<div class="datepicker" data-datepicker><input class="input" type="' . ($withTime ? 'datetime-local' : 'date') . '" value="' . e($value) . '" ' . control_attrs($p, $id) . '></div>';
echo field_wrap($p, $control);
