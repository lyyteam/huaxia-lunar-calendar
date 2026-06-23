<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\EightChar;
use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 大规模属性测试（确定性伪随机，无需手工对照表）
 */
final class PropertyCases
{
    private const GAN_ZHI = '/^[甲乙丙丁戊己庚辛壬癸][子丑寅卯辰巳午未申酉戌亥]$/u';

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
        $this->cases[] = ['1200 组随机时刻四柱格式合法', function () {
            for ($i = 0; $i < 1200; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i);
                $ec = $this->eightChar($y, $m, $d, $h, $min, 2);
                foreach (['getYear', 'getMonth', 'getDay', 'getTime'] as $method) {
                    $gz = $ec->{$method}();
                    if (!preg_match(self::GAN_ZHI, $gz)) {
                        throw new \RuntimeException("{$y}-{$m}-{$d} {$method}={$gz} 格式非法");
                    }
                }
            }
        }];

        $this->cases[] = ['1200 组八字与农历 Exact 一致', function () {
            for ($i = 0; $i < 1200; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i);
                $solar = Solar::fromYmdHms($y, $m, $d, $h, $min, 0);
                $lunar = $solar->getLunar();
                $ec = $lunar->getEightChar();
                $ec->setSect(2);
                if ($ec->getYear() !== $lunar->getYearInGanZhiExact()) {
                    throw new \RuntimeException("年柱不一致 {$y}-{$m}-{$d}");
                }
                if ($ec->getMonth() !== $lunar->getMonthInGanZhiExact()) {
                    throw new \RuntimeException("月柱不一致 {$y}-{$m}-{$d}");
                }
                if ($ec->getDay() !== $lunar->getDayInGanZhiExact2()) {
                    throw new \RuntimeException("日柱不一致 {$y}-{$m}-{$d}");
                }
            }
        }];

        $this->cases[] = ['800 组顺逆规则', function () {
            for ($i = 0; $i < 800; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i + 3000);
                $gender = $i % 2;
                $ec = $this->eightChar($y, $m, $d, $h, $min, 2);
                $yun = $ec->getYun($gender, 2);
                $yang = $ec->getLunar()->getYearGanIndexExact() % 2 === 0;
                $man = $gender === 1;
                $expect = ($yang && $man) || (!$yang && !$man);
                if ($yun->isForward() !== $expect) {
                    throw new \RuntimeException("顺逆规则失败 {$y}-{$m}-{$d} gender={$gender}");
                }
            }
        }];

        $this->cases[] = ['800 组大运干支链式推导', function () {
            for ($i = 0; $i < 800; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i + 5000);
                $gender = $i % 2;
                $ec = $this->eightChar($y, $m, $d, $h, $min, 2);
                $yun = $ec->getYun($gender, 2);
                $list = $yun->getDaYunBy(6);
                $base = LunarUtil::getJiaZiIndex($ec->getLunar()->getMonthInGanZhiExact());
                $step = $yun->isForward() ? 1 : -1;
                for ($j = 1; $j <= 5; $j++) {
                    $expectIdx = ($base + $step * $j + 60) % 60;
                    $actualIdx = LunarUtil::getJiaZiIndex($list[$j]->getGanZhi());
                    if ($expectIdx !== $actualIdx) {
                        throw new \RuntimeException("第{$j}步大运推导错误 {$y}-{$m}-{$d}");
                    }
                }
            }
        }];

        $this->cases[] = ['400 组立春前后年柱必变', function () {
            for ($year = 1950; $year <= 2050; $year += 2) {
                $table = Solar::fromYmd($year, 1, 1)->getLunar()->getJieQiTable();
                $lc = $table['立春'];
                $before = $this->shiftSolar($lc, -60);
                $after = $this->shiftSolar($lc, 60);
                $yBefore = $before->getLunar()->getYearInGanZhiExact();
                $yAfter = $after->getLunar()->getYearInGanZhiExact();
                if ($yBefore === $yAfter) {
                    throw new \RuntimeException("{$year} 立春前后年柱未变化");
                }
            }
        }];

        $this->cases[] = ['400 组换节前后月柱必变', function () {
            for ($i = 0; $i < 400; $i++) {
                [$y, $m, $d] = $this->seedDate($i + 7000);
                $solar = Solar::fromYmdHms($y, $m, $d, 12, 0, 0);
                $nextJie = $solar->getLunar()->getNextJie();
                if ($nextJie === null) {
                    continue;
                }
                $jq = $nextJie->getSolar();
                $before = $this->shiftSolar($jq, -60);
                $after = $this->shiftSolar($jq, 60);
                $mBefore = $before->getLunar()->getMonthInGanZhiExact();
                $mAfter = $after->getLunar()->getMonthInGanZhiExact();
                if ($mBefore === $mAfter) {
                    throw new \RuntimeException("{$y}-{$m}-{$d} 换节前后月柱未变化");
                }
            }
        }];

        $this->cases[] = ['600 组 noon 日柱 60 甲子进位', function () {
            for ($i = 0; $i < 600; $i++) {
                [$y, $m, $d] = $this->seedDate($i + 9000);
                if (!checkdate($m, $d, $y)) {
                    continue;
                }
                $todaySolar = Solar::fromYmdHms($y, $m, $d, 12, 0, 0);
                $nextSolar = Solar::fromJulianDay($todaySolar->getJulianDay() + 1);
                $today = $todaySolar->getLunar()->getDayInGanZhiExact2();
                $next = $nextSolar->getLunar()->getDayInGanZhiExact2();
                $idx1 = LunarUtil::getJiaZiIndex($today);
                $idx2 = LunarUtil::getJiaZiIndex($next);
                if (($idx1 + 1) % 60 !== $idx2) {
                    throw new \RuntimeException("{$y}-{$m}-{$d} 日柱未进位 {$today}→{$next}");
                }
            }
        }];

        $this->cases[] = ['400 组起运公历在合理区间', function () {
            for ($i = 0; $i < 400; $i++) {
                [$y, $m, $d, $h, $min] = $this->seedDateTime($i + 11000);
                $ec = $this->eightChar($y, $m, $d, $h, $min, 2);
                $yun = $ec->getYun($i % 2, 2);
                $birth = Solar::fromYmdHms($y, $m, $d, $h, $min, 0);
                $start = $yun->getStartSolar();
                $deltaDays = abs($start->subtract($birth));
                if ($deltaDays > 365 * 12) {
                    throw new \RuntimeException("起运距出生 {$deltaDays} 天异常");
                }
            }
        }];
    }

    /**
     * @return array{0:int,1:int,2:int,3:int,4:int}
     */
    private function seedDateTime(int $seed): array
    {
        [$y, $m, $d] = $this->seedDate($seed);
        $h = ($seed * 7 + 3) % 24;
        $min = ($seed * 11) % 60;

        return [$y, $m, $d, $h, $min];
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    private function seedDate(int $seed): array
    {
        $y = 1950 + ($seed * 17) % 71;
        $m = 1 + ($seed * 5) % 12;
        $maxDay = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        $d = 1 + ($seed * 13) % $maxDay;

        return [$y, $m, $d];
    }

    private function eightChar(int $y, int $m, int $d, int $h, int $min, int $sect): EightChar
    {
        $ec = Solar::fromYmdHms($y, $m, $d, $h, $min, 0)->getLunar()->getEightChar();
        $ec->setSect($sect);

        return $ec;
    }

    private function shiftSolar(Solar $solar, int $seconds): Solar
    {
        $jd = $solar->getJulianDay() + $seconds / 86400.0;

        return Solar::fromJulianDay($jd);
    }
}
