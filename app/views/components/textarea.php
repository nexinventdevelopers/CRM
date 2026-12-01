<?php
/** @var array $p  name, label, value, rows, placeholder, help, maxlength, counter, required, span */
$id = field_id($p);
$value = old($p['name'], $p['value'] ?? '');
$control = '<textarea class="textarea" rows="' . (int) ($p['rows'] ?? 4) . '" ' . control_attrs($p, $id) . '>' . e($value) . '</textarea>';
echo field_wrap($p, $control);
