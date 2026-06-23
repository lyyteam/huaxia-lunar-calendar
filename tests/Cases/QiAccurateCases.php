<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\CityLongitudeUtil;
use Lyyteam\HuaxiaLunar\Util\JieQiTableUtil;
use Lyyteam\HuaxiaLunar\Util\ShouXingUtil;

/**
 * 1900–2100：qiAccurate2 与节气表自洽
 */
final class QiAccurateCases
{
    /** @var list<int> */
    private const TERM_MONTHS = [1, 1, 2, 2, 3, 3, 4, 4, 5, 5, 6, 6, 7, 7, 8, 8, 9, 9, 10, 10, 11, 11, 12, 12];

    /** @var list<array{0:string,1:callable():void}> */
    private array $cases = [];

    public function __construct()
    {
        $this->registerCases();
    }

    public function run(): int
    {
        $failed = 0;
        foreach ($this->cases as [$name, $fn]) {
            try {
                $fn();
                echo "  ✓ {$name}\n";
            } catch (\Throwable $e) {
                $failed++;
                echo "  ✗ {$name}\n    {$e->getMessage()}\n";
            }
        }

        return $failed;
    }

    private function registerCases(): void
    {
        $this->cases[] = ['1900–2100 每 10 年 24 节气 qiAccurate2 ≤2 秒', function () {
            $n = 0;
            for ($year = 1900; $year <= 2100; $year += 10) {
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
                    $n++;
                }
            }
            echo "    （{$n} 项）\n";
        }];

        $this->cases[] = ['城市经度库解析', function () {
            $bj = CityLongitudeUtil::resolve('北京');
            if ($bj === null || abs($bj['longitude'] - 116.40) > 0.1) {
                throw new \RuntimeException('北京经度解析失败');
            }
            $sh = CityLongitudeUtil::resolve('上海市');
            if ($sh === null || abs($sh['longitude'] - 121.47) > 0.1) {
                throw new \RuntimeException('上海经度解析失败');
            }
        }];
    }
}
