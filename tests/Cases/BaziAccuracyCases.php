<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\EightChar;
use Lyyteam\HuaxiaLunar\Solar;

final class BaziAccuracyCases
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
        $this->cases[] = ['1986-05-29 四柱', function () {
            $ec = $this->eightChar('1986-05-29', 8, 30, 2);
            $this->assertSame('丙寅', $ec->getYear());
            $this->assertSame('癸巳', $ec->getMonth());
            $this->assertSame('癸酉', $ec->getDay());
            $this->assertSame('丙辰', $ec->getTime());
        }];

        $this->cases[] = ['晚子时流派二：庚午日 + 丙子时', function () {
            $ec = $this->eightChar('1995-06-08', 23, 30, 2);
            $this->assertSame('庚午', $ec->getDay());
            $this->assertSame('丙子', $ec->getTime());
        }];

        $this->cases[] = ['晚子时流派一：辛未日 + 戊子时', function () {
            $ec = $this->eightChar('1995-06-08', 23, 30, 1);
            $this->assertSame('辛未', $ec->getDay());
            $this->assertSame('戊子', $ec->getTime());
        }];

        $this->cases[] = ['1984-02-04 18:00 立春前仍为癸亥年', function () {
            $ec = $this->eightChar('1984-02-04', 18, 0, 2);
            $this->assertSame('癸亥', $ec->getYear());
            $this->assertSame('乙丑', $ec->getMonth());
        }];

        $this->cases[] = ['1984-02-04 23:30 立春后为甲子年', function () {
            $ec = $this->eightChar('1984-02-04', 23, 30, 2);
            $this->assertSame('甲子', $ec->getYear());
            $this->assertSame('丙寅', $ec->getMonth());
        }];

        $this->cases[] = ['生肖与年柱均以立春为准', function () {
            $l = Solar::fromYmdHms(1984, 2, 4, 10, 0, 0)->getLunar();
            $this->assertSame('癸亥', $l->getYearInGanZhiExact());
            $this->assertSame('猪', $l->getYearShengXiaoExact());
        }];

        $this->cases[] = ['1984 立春时刻（紫金山天文台）', function () {
            $t = Solar::fromYmdHms(1984, 1, 1, 0, 0, 0)->getLunar()->getJieQiTable()['立春']->toYmdHms();
            $this->assertSame('1984-02-04 23:18:44', $t);
        }];

        $this->cases[] = ['2024 立春时刻', function () {
            $t = Solar::fromYmdHms(2024, 1, 1, 0, 0, 0)->getLunar()->getJieQiTable()['立春']->toYmdHms();
            $this->assertNearTime('2024-02-04 16:27:07', $t, 120);
        }];

        $this->cases[] = ['1986 小满时刻', function () {
            $t = Solar::fromYmdHms(1986, 1, 1, 0, 0, 0)->getLunar()->getJieQiTable()['小满']->toYmdHms();
            $this->assertSame('1986-05-21 16:27:55', $t);
        }];

        $this->cases[] = ['2023 闰二月', function () {
            $text = Solar::fromYmd(2023, 3, 22)->getLunar()->toString();
            $this->assertStringContains('闰二月', $text);
        }];

        $this->cases[] = ['1986-05-29 08:30 均时差（寿星历）约 +2.7 分', function () {
            $eot = \Lyyteam\HuaxiaLunar\Util\TrueSolarUtil::equationOfTimeMinutes(1986, 5, 29, 8, 30);
            if ($eot < 2.0 || $eot > 3.5) {
                throw new \RuntimeException("均时差超出预期范围: {$eot}");
            }
        }];

        $this->cases[] = ['1987 夏令时区间识别', function () {
            $this->assertSame(true, \Lyyteam\HuaxiaLunar\Util\TrueSolarUtil::isChinaDst(1987, 7, 1));
            $this->assertSame(false, \Lyyteam\HuaxiaLunar\Util\TrueSolarUtil::isChinaDst(1986, 5, 1));
        }];

        $this->cases[] = ['1986-05-29 男 起运（分钟算法）', function () {
            $ec = $this->eightChar('1986-05-29', 8, 30, 2);
            $yun = $ec->getYun(1, 2);
            $this->assertSame(true, $yun->isForward());
            $this->assertSame(2, $yun->getStartYear());
            $this->assertSame(7, $yun->getStartMonth());
            $this->assertSame(26, $yun->getStartDay());
            $this->assertSame('1989-01-24', $yun->getStartSolar()->toYmd());
            $daYun = $yun->getDaYunBy(2);
            $this->assertSame('甲午', $daYun[1]->getGanZhi());
        }];

        $this->cases[] = ['换月节令：立夏后月柱为癸巳', function () {
            $ec = $this->eightChar('1986-05-29', 8, 30, 2);
            $this->assertSame('癸巳', $ec->getMonth());
        }];
    }

    private function eightChar(string $birthday, int $hour, int $minute, int $sect): EightChar
    {
        [$y, $m, $d] = array_map('intval', explode('-', $birthday));
        $ec = Solar::fromYmdHms($y, $m, $d, $hour, $minute, 0)->getLunar()->getEightChar();
        $ec->setSect($sect);

        return $ec;
    }

    private function assertSame(mixed $expected, mixed $actual): void
    {
        if ($expected !== $actual) {
            throw new \RuntimeException("期望 {$expected}，实际 {$actual}");
        }
    }

    private function assertNearTime(string $expected, string $actual, int $seconds): void
    {
        $delta = abs(strtotime(str_replace('-', '/', $expected)) - strtotime(str_replace('-', '/', $actual)));
        if ($delta > $seconds) {
            throw new \RuntimeException("期望≈{$expected}，实际 {$actual}，差 {$delta} 秒");
        }
    }

    private function assertStringContains(string $needle, string $haystack): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new \RuntimeException("期望包含 {$needle}，实际 {$haystack}");
        }
    }
}
