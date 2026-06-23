<?php
declare(strict_types=1);

/**
 * 独立仓库优先使用包内 vendor；monorepo 开发时回退到项目根 vendor
 */
$candidates = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
];

foreach ($candidates as $autoload) {
    if (is_file($autoload)) {
        require $autoload;
        return;
    }
}

fwrite(STDERR, "未找到 autoload.php，请执行 composer install\n");
exit(1);
