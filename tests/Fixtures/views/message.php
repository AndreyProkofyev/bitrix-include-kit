<?php

declare(strict_types=1);

/** @var \Proand\Bitrix\Include\Tests\Fixtures\Message $data */
echo $data->text;
if ($data->nested !== null) {
    echo '(', ($data->nested)(), ')', $data->text;
}
