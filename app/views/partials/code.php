<?php /** Copyable code block. @var string $code */ ?>
<div class="code"><pre><code><?= e($code) ?></code></pre><button type="button" class="btn btn-ghost btn-icon btn-sm code-copy" aria-label="Copy" onclick="navigator.clipboard.writeText(this.previousElementSibling.innerText).then(() => window.CRM.toast('Copied to clipboard', 'info'))"><?= icon('copy') ?></button></div>
