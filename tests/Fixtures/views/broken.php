<?php

declare(strict_types=1);

echo 'partial';
ob_start();
echo 'nested';
throw new DomainException(message: 'View failed.');
