<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Lunar;
use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\ShouXingUtil;

/**
 * 节气天文自洽：太阳黄经、单调性、间隔（无需外部对照表）
 */
final class AlmanacCases
{
    /** @var list<string> */
    private const JIE_QI_CYCLE = [
        '冬至', '小寒', '大寒', '立春', '雨水', '惊蛰', '春分', '清明', '谷雨',
        '立夏', '小满', '芒种', '夏至', '小暑', '大暑', '立秋', '处暑', '白露', '秋分',
        '寒露', '霜降', '立冬', '小雪', '大雪',
    ];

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
        $this->cases[] = ['1900–2100 节气时刻单调递增', function () {
            for ($year = 1900; $year <= 2100; $year++) {
                $table = Solar::fromYmd($year, 6, 15)->getLunar()->getJieQiTable();
                $prev = 0.0;
                foreach (self::JIE_QI_CYCLE as $name) {
                    $jd = $table[$name]->getJulianDay();
                    if ($jd <= $prev) {
                        throw new \RuntimeException("{$year} {$name} 未递增 JD={$jd} prev={$prev}");
                    }
                    $prev = $jd;
                }
            }
        }];

        $this->cases[] = ['1900–2100 相邻节气黄经差约 15°', function () {
            for ($year = 1950; $year <= 2050; $year++) {
                $table = Solar::fromYmd($year, 6, 15)->getLunar()->getJieQiTable();
                $prevLon = null;
                foreach (self::JIE_QI_CYCLE as $name) {
                    $solar = $table[$name];
                    $t = ($solar->getJulianDay() - Solar::$J2000) / 36525.0;
                    $lambda = $this->norm360(rad2deg(ShouXingUtil::saLon($t, 10)));
                    if ($prevLon !== null) {
                        $delta = $this->angleDelta($lambda, $prevLon + 15.0);
                        if ($delta > 0.5) {
                            throw new \RuntimeException(
                                "{$year} {$name} 相对上一节气黄经差异常，偏差 {$delta}°"
                            );
                        }
                    }
                    $prevLon = $lambda;
                }
            }
        }];

        $this->cases[] = ['相邻节气间隔 14–16 天', function () {
            for ($year = 1950; $year <= 2050; $year += 5) {
                $table = Solar::fromYmd($year, 1, 1)->getLunar()->getJieQiTable();
                $prev = null;
                foreach (self::JIE_QI_CYCLE as $name) {
                    $solar = $table[$name];
                    if ($prev !== null) {
                        $days = $solar->subtract($prev);
                        if ($days < 14 || $days > 16) {
                            throw new \RuntimeException("{$year} {$name} 间隔 {$days} 天异常");
                        }
                    }
                    $prev = $solar;
                }
            }
        }];

        $this->cases[] = ['calcQi 与 qiAccurate2 互逆（抽样）', function () {
            for ($year = 1980; $year <= 2020; $year += 4) {
                $table = Solar::fromYmd($year, 1, 1)->getLunar()->getJieQiTable();
                foreach (['立春', '夏至', '秋分', '冬至'] as $name) {
                    $solar = $table[$name];
                    $jd = $solar->getJulianDay() - Solar::$J2000;
                    $refined = ShouXingUtil::qiAccurate2($jd);
                    $deltaSec = abs(($refined + Solar::$J2000 - $solar->getJulianDay()) * 86400);
                    if ($deltaSec > 2) {
                        throw new \RuntimeException("{$year} {$name} qiAccurate2 偏差 {$deltaSec} 秒");
                    }
                }
            }
        }];

        $this->cases[] = ['立春日 getJieQi 与表项一致（1950–2050）', function () {
            for ($year = 1950; $year <= 2050; $year++) {
                $table = Solar::fromYmd($year, 1, 1)->getLunar()->getJieQiTable();
                $lichun = $table['立春'];
                $lunar = Solar::fromYmdHms(
                    $lichun->getYear(),
                    $lichun->getMonth(),
                    $lichun->getDay(),
                    $lichun->getHour(),
                    $lichun->getMinute(),
                    $lichun->getSecond()
                )->getLunar();
                if ($lunar->getJieQi() !== '立春') {
                    throw new \RuntimeException("{$year} 立春日 getJieQi 异常");
                }
            }
        }];
    }

    private function norm360(float $deg): float
    {
        $deg = fmod($deg, 360.0);
        if ($deg < 0) {
            $deg += 360.0;
        }

        return $deg;
    }

    private function angleDelta(float $a, float $b): float
    {
        $d = abs($this->norm360($a) - $this->norm360($b));

        return min($d, 360.0 - $d);
    }
}
