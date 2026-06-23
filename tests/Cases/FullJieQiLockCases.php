<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\JieQiTableUtil;
use Lyyteam\HuaxiaLunar\Util\ShouXingUtil;

/**
 * 1950–2050 全量 24 节气：表项 vs qiAccurate2 双锁（2424 项）
 */
final class FullJieQiLockCases
{
    /** @var list<int> 与 ORDER 一一对应的公历月 */
    private const TERM_MONTHS = [1, 1, 2, 2, 3, 3, 4, 4, 5, 5, 6, 6, 7, 7, 8, 8, 9, 9, 10, 10, 11, 11, 12, 12];

    public function run(): int
    {
        $failed = 0;
        $checked = 0;
        try {
            for ($year = 1950; $year <= 2050; $year++) {
                foreach (JieQiTableUtil::ORDER as $i => $name) {
                    $month = self::TERM_MONTHS[$i];
                    $table = JieQiTableUtil::tableForMonth($year, $month);
                    $solar = JieQiTableUtil::resolveTerm($table, $name, $year, $month);
                    $jd = $solar->getJulianDay() - Solar::$J2000;
                    $refined = ShouXingUtil::qiAccurate2($jd);
                    $deltaSec = abs(($refined + Solar::$J2000 - $solar->getJulianDay()) * 86400);
                    if ($deltaSec > 2) {
                        throw new \RuntimeException("{$year} {$name} 偏差 {$deltaSec} 秒");
                    }
                    $checked++;
                }
            }
            echo "  ✓ 1950–2050 全 24 节气双锁（{$checked} 项，≤2 秒）\n";
        } catch (\Throwable $e) {
            $failed++;
            echo "  ✗ 1950–2050 全 24 节气双锁\n    {$e->getMessage()}\n";
        }

        return $failed;
    }
}
