<?php if ($cartServices !== []): ?>
    <?php
    $cartAddonTotal = (float) ($cartAddonTotal ?? 0.0);
    $cartTotal = array_sum(array_map(static fn (array $service): float => (float) $service['price'], $cartServices)) + $cartAddonTotal;
    ?>
    <section class="panel booking-note">
        <div>
            <span class="eyebrow">YOUR VISIT · <?= count($cartServices) ?> <?= count($cartServices) === 1 ? 'SERVICE' : 'SERVICES' ?></span>
            <h3><?= esc(implode(' · ', array_column($cartServices, 'name'))) ?></h3>
            <p>
                Estimated total ₱<?= esc(number_format($cartTotal, 2)) ?><?php if ($cartAddonTotal > 0): ?> (includes ₱<?= esc(number_format($cartAddonTotal, 2)) ?> add-ons)<?php endif ?> · 20% deposit ₱<?= esc(number_format(round($cartTotal * 0.2, 2), 2)) ?>. The final total and deposit are calculated on the server.
            </p>
        </div>
        <a class="primary-btn" href="<?= site_url('book/visit') ?>">Choose dates &amp; times <?= icon('arrow-right') ?></a>
    </section>
<?php endif ?>
