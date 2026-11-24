<?php
$signedIn = (bool) session('user_id');
?>
<?php if ($cartServices !== []): ?>
    <?php $cartTotal = array_sum(array_map(static fn (array $service): float => (float) $service['price'], $cartServices)); ?>
    <a class="lp-btn lp-btn-primary" href="<?= site_url($signedIn ? 'book/visit' : 'login#service-menu') ?>">
        <?= $signedIn ? 'Choose dates &amp; times' : 'Continue with ' . count($cartServices) . ' selected ' . (count($cartServices) === 1 ? 'service' : 'services') ?>
    </a>
    <span class="lp-services-note"><?= count($cartServices) ?> <?= count($cartServices) === 1 ? 'service' : 'services' ?> · total ₱<?= esc(number_format($cartTotal, 2)) ?> · 20% deposit ₱<?= esc(number_format(round($cartTotal * 0.2, 2), 2)) ?></span>
<?php elseif ($signedIn): ?>
    <a class="lp-btn lp-btn-primary" href="<?= site_url('book') ?>">Choose services</a>
    <span class="lp-services-note">You're signed in as <?= esc(session('user_name') ?? 'a guest') ?>.</span>
<?php else: ?>
    <a class="lp-btn lp-btn-primary" href="<?= site_url('login#service-menu') ?>">Choose services</a>
    <a class="lp-btn lp-btn-ghost" href="<?= site_url('login') ?>">Sign in</a>
<?php endif ?>
