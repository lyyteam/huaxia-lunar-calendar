<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;

/**
 * 公历 ↔ 农历往返一致性
 */
final class RoundTripCases
{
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
        $this->cases[] = ['800 组 公历→农历→公历 日期一致', function () {
            for ($i = 0; $i < 800; $i++) {
                $y = 1950 + ($i * 17) % 71;
                $m = 1 + ($i * 5) % 12;
                $maxDay = cal_days_in_month(CAL_GREGORIAN, $m, $y);
                $d = 1 + ($i * 13) % $maxDay;
                $solar = Solar::fromYmdHms($y, $m, $d, 12, 0, 0);
                $back = $solar->getLunar()->getSolar();
                if ($back->toYmd() !== $solar->toYmd()) {
                    throw new \RuntimeException("{$y}-{$m}-{$d} 往返失败 {$back->toYmd()}");
                }
            }
        }];

        $this->cases[] = ['800 组 儒略日 round-trip', function () {
            for ($i = 0; $i < 800; $i++) {
                $y = 1980 + ($i * 11) % 40;
                $m = 1 + ($i * 3) % 12;
                $maxDay = cal_days_in_month(CAL_GREGORIAN, $m, $y);
                $d = 1 + ($i * 7) % $maxDay;
                $solar = Solar::fromYmdHms($y, $m, $d, 8, 30, 0);
                $jd = $solar->getJulianDay();
                $back = Solar::fromJulianDay($jd);
                if ($back->toYmdHms() !== $solar->toYmdHms()) {
                    throw new \RuntimeException("JD 往返失败 {$solar->toYmdHms()}");
                }
            }
        }];
    }
}
