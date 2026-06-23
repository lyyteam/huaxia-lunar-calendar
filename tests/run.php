<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Lyyteam\HuaxiaLunar\Tests\Cases\AlmanacCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\AlgorithmSnapshotCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\BaziAccuracyCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\BoundaryCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\ConsistencyCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\CrossValidationCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\ExternalAlmanacCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\FullJieQiLockCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\GeneratedBaziReferenceCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\PropertyCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\PublishedAnchorsCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\QiAccurateCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\ReferenceCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\RoundTripCases;
use Lyyteam\HuaxiaLunar\Tests\Cases\YunSectCases;

$totalFailed = 0;

echo "=== 基础准确性 ===\n";
$totalFailed += (new BaziAccuracyCases())->run();

echo "\n=== 权威对照（四柱+起运+大运）===\n";
$totalFailed += (new ReferenceCases())->run();

echo "\n=== 边界专项 ===\n";
$totalFailed += (new BoundaryCases())->run();

echo "\n=== 规则一致性 ===\n";
$totalFailed += (new ConsistencyCases())->run();

echo "\n=== 交叉验证 ===\n";
$totalFailed += (new CrossValidationCases())->run();

echo "\n=== 节气天文自洽 ===\n";
$totalFailed += (new AlmanacCases())->run();

echo "\n=== 属性测试（1200+ 组）===\n";
$totalFailed += (new PropertyCases())->run();

echo "\n=== 算法快照回归 ===\n";
$totalFailed += (new AlgorithmSnapshotCases())->run();

echo "\n=== 香港天文台节气对照 ===\n";
$totalFailed += (new ExternalAlmanacCases())->run();

echo "\n=== 起运流派交叉 ===\n";
$totalFailed += (new YunSectCases())->run();

echo "\n=== 历法往返 ===\n";
$totalFailed += (new RoundTripCases())->run();

echo "\n=== 全历史 qiAccurate 自洽 ===\n";
$totalFailed += (new QiAccurateCases())->run();

echo "\n=== 合并锚点对照（HKO+秒级）===\n";
$totalFailed += (new PublishedAnchorsCases())->run();

echo "\n=== 1950–2050 全节气双锁 ===\n";
$totalFailed += (new FullJieQiLockCases())->run();

echo "\n=== 程序化四柱快照 ===\n";
$totalFailed += (new GeneratedBaziReferenceCases())->run();

echo "\n" . ($totalFailed === 0 ? '全部通过' : "失败 {$totalFailed} 项") . "\n";
exit($totalFailed > 0 ? 1 : 0);
