<?php $demo = demo_mode(); ?>
<div class="auth">
  <section class="auth-panel">
    <div class="auth-card stack-lg">
      <a class="brand" href="<?= e(url('/')) ?>" style="padding:0">
        <span class="brand-mark">N</span>
        <span class="brand-name">Nexinvent<small>CRM</small></span>
      </a>
      <div>
        <h1>Sign in to your workspace</h1>
        <p class="muted mt-2">Manage contacts, deals and follow-ups in one place.</p>
      </div>

      <form method="post" action="<?= e(url('/login')) ?>" class="stack" novalidate>
        <?= csrf_field() ?>
        <?= component('input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'placeholder' => 'you@company.co.ke', 'required' => true, 'autocomplete' => 'username', 'autofocus' => true, 'value' => $demo ? 'admin@nexinvent.test' : '']) ?>
        <?= component('input', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'icon' => 'lock', 'placeholder' => '••••••••', 'required' => true, 'autocomplete' => 'current-password']) ?>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Sign in<?= icon('arrow-right') ?></button>
      </form>

      <?php if ($demo): ?>
        <div class="card">
          <div class="card-head"><h3>Demo accounts</h3><span class="badge badge-accent">Password: demo1234</span></div>
          <div class="card-body is-flush">
            <?php foreach ([['Amina Odhiambo', 'admin@nexinvent.test', 'Admin'], ['Brian Kiprotich', 'brian@nexinvent.test', 'Staff'], ['Grace Wanjiku', 'grace@nexinvent.test', 'Staff']] as [$n, $em, $r]): ?>
              <button type="button" class="dropdown-item" style="border-radius:0;padding:10px 20px" onclick="document.getElementById('f-email').value='<?= e($em) ?>';document.getElementById('f-password').value='demo1234';document.getElementById('f-password').focus()">
                <?= component('avatar', ['name' => $n, 'size' => 'sm']) ?>
                <span class="grow"><strong class="small"><?= e($n) ?></strong><span class="xs subtle" style="display:block"><?= e($em) ?></span></span>
                <span class="badge <?= $r === 'Admin' ? 'badge-accent' : 'badge-muted' ?>"><?= $r ?></span>
              </button>
            <?php endforeach ?>
          </div>
        </div>
      <?php endif ?>
    </div>
  </section>

  <aside class="auth-aside" aria-hidden="true">
    <div>
      <h2>Close more deals with less admin.</h2>
      <p>A lightweight CRM built for Kenyan SMEs — track leads from first call to paid invoice, with automatic follow-up reminders.</p>
      <div class="auth-mock">
        <?php foreach (['New', 'Proposal', 'Won'] as $c): ?>
          <div class="auth-mock-col"><span><?= $c ?></span><div class="auth-mock-card"></div><div class="auth-mock-card"></div><?php if ($c !== 'Won'): ?><div class="auth-mock-card"></div><?php endif ?></div>
        <?php endforeach ?>
      </div>
    </div>
    <div class="stack-sm">
      <div class="auth-feature"><?= icon('kanban') ?><span>Drag-and-drop pipeline from New to Won</span></div>
      <div class="auth-feature"><?= icon('bell') ?><span>Email reminders for overdue follow-ups</span></div>
      <div class="auth-feature"><?= icon('receipt') ?><span>Quotes that convert into invoices in one click</span></div>
    </div>
  </aside>
</div>
