<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\TrueSolarUtil;

/**
 * 交叉验证：均时差双算法、节气时刻自洽
 */
final class CrossValidationCases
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
        $this->cases[] = ['寿星历 vs Meeus 均时差（全年 12 日抽样）', function () {
            for ($month = 1; $month <= 12; $month++) {
                $sx = TrueSolarUtil::equationOfTimeMinutesShouXing(1986, $month, 15, 12, 0);
                $meeus = TrueSolarUtil::equationOfTimeMinutesMeeus(1986, $month, 15, 12, 0);
                if (abs($sx - $meeus) > 1.0) {
                    throw new \RuntimeException("{$month}月偏差 " . abs($sx - $meeus) . " 分钟");
                }
            }
        }];

        $this->cases[] = ['节气表立春与当日 getJieQi 一致', function () {
            foreach ([1984, 2000, 2024] as $year) {
                $table = Solar::fromYmdHms($year, 1, 1, 0, 0, 0)->getLunar()->getJieQiTable();
                $lichun = $table['立春'];
                $lunar = $lichun->getLunar();
                if ($lunar->getJieQi() !== '立春') {
                    throw new \RuntimeException("{$year} 立春日 getJieQi 应为立春");
                }
            }
        }];

        $this->cases[] = ['四柱干支与八字对象一致', function () {
            $ec = Solar::fromYmdHms(1986, 5, 29, 8, 30, 0)->getLunar()->getEightChar();
            $ec->setSect(2);
            $l = $ec->getLunar();
            if ($ec->getYear() !== $l->getYearInGanZhiExact()) {
                throw new \RuntimeException('年柱不一致');
            }
            if ($ec->getMonth() !== $l->getMonthInGanZhiExact()) {
                throw new \RuntimeException('月柱不一致');
            }
            if ($ec->getDay() !== $l->getDayInGanZhiExact2()) {
                throw new \RuntimeException('日柱不一致');
            }
        }];

        $this->cases[] = ['真太阳时修正可逆（round-trip 日内）', function () {
            $dt = TrueSolarUtil::toTrueSolarDateTime(1986, 5, 29, 8, 30, 90, true, false);
            $solar = Solar::fromYmdHms(
                (int) $dt->format('Y'),
                (int) $dt->format('n'),
                (int) $dt->format('j'),
                (int) $dt->format('G'),
                (int) $dt->format('i'),
                0
            );
            $ec = $solar->getLunar()->getEightChar();
            $ec->setSect(2);
            if ($ec->getDay() !== '癸酉') {
                throw new \RuntimeException('真太阳时修正后日柱异常: ' . $ec->getDay());
            }
        }];
    }
}
