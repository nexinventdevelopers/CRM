<?php /** @var array $item */ ?>
<tr data-line>
  <td class="drag" aria-hidden="true"><?= icon('grip') ?></td>
  <td class="col-desc"><input class="input" name="item_description[]" value="<?= e($item['description']) ?>" placeholder="Description of work or product" maxlength="255" aria-label="Description"></td>
  <td class="col-qty"><input class="input text-right" type="number" name="item_quantity[]" value="<?= e($item['quantity']) ?>" min="0" step="0.01" aria-label="Quantity" data-qty></td>
  <td class="col-price"><input class="input text-right" type="number" name="item_price[]" value="<?= e($item['unit_price']) ?>" min="0" step="0.01" placeholder="0.00" aria-label="Unit price" data-price></td>
  <td class="col-total" data-line-total>—</td>
  <td class="col-remove"><button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove-line aria-label="Remove line"><?= icon('trash') ?></button></td>
</tr>
