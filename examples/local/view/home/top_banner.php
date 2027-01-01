<?php

declare(strict_types=1);

/** @var \App\BannerData $data */
?>
<aside class="top-banner">
    <a href="<?= htmlspecialchars(string: $data->url, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>">
        <?= htmlspecialchars(string: $data->text, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>
    </a>
</aside>
