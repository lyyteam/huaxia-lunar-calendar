<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;

/**
 * 起运 sect1（时辰）与 sect2（分钟）交叉一致性
 */
final class YunSectCases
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
        $this->cases[] = ['600 组 sect1/sect2 顺逆一致', function () {
            for ($i = 0; $i < 600; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i);
                $gender = $i % 2;
                $ec = Solar::fromYmdHms($y, $m, $d, $h, $min, 0)->getLunar()->getEightChar();
                $ec->setSect(2);
                $y1 = $ec->getYun($gender, 1);
                $y2 = $ec->getYun($gender, 2);
                if ($y1->isForward() !== $y2->isForward()) {
                    throw new \RuntimeException("{$y}-{$m}-{$d} 顺逆不一致");
                }
            }
        }];

        $this->cases[] = ['600 组 sect1/sect2 第一步大运相同', function () {
            for ($i = 0; $i < 600; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i + 2000);
                $gender = $i % 2;
                $ec = Solar::fromYmdHms($y, $m, $d, $h, $min, 0)->getLunar()->getEightChar();
                $ec->setSect(2);
                $d1 = $ec->getYun($gender, 1)->getDaYunBy(2)[1]->getGanZhi();
                $d2 = $ec->getYun($gender, 2)->getDaYunBy(2)[1]->getGanZhi();
                if ($d1 !== $d2) {
                    throw new \RuntimeException("{$y}-{$m}-{$d} 第一步大运不同 {$d1} vs {$d2}");
                }
            }
        }];

        $this->cases[] = ['600 组 sect2 起运不早于 sect1 超过 45 天（顺排）', function () {
            for ($i = 0; $i < 600; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i + 4000);
                $gender = $i % 2;
                $ec = Solar::fromYmdHms($y, $m, $d, $h, $min, 0)->getLunar()->getEightChar();
                $ec->setSect(2);
                $y1 = $ec->getYun($gender, 1);
                $y2 = $ec->getYun($gender, 2);
                if (!$y1->isForward()) {
                    continue;
                }
                $s1 = $y1->getStartSolar();
                $s2 = $y2->getStartSolar();
                $gap = $s2->subtract($s1);
                if ($gap < -45 || $gap > 45) {
                    throw new \RuntimeException("{$y}-{$m}-{$d} 起运公历差距 {$gap} 天异常");
                }
            }
        }];
    }

    /**
     * @return array{0:int,1:int,2:int,3:int,4:int}
     */
    private function seedDateTime(int $seed): array
    {
        $y = 1960 + ($seed * 19) % 60;
        $m = 1 + ($seed * 5) % 12;
        $maxDay = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        $d = 1 + ($seed * 13) % $maxDay;
        $h = ($seed * 7 + 3) % 24;
        $min = ($seed * 11) % 60;

        return [$y, $m, $d, $h, $min];
    }
}
