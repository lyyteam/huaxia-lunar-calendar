<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\EightChar;
use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\TrueSolarUtil;

/**
 * 立春 / 换节 / 子时 / 均时差 边界专项
 */
final class BoundaryCases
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
        $this->cases[] = ['2024 立春前 16:00 仍为癸卯年', function () {
            $ec = $this->eightChar('2024-02-04', 16, 0, 2);
            $this->assertSame('癸卯', $ec->getYear());
            $this->assertSame('乙丑', $ec->getMonth());
        }];

        $this->cases[] = ['2024 立春后 17:00 换甲辰年', function () {
            $ec = $this->eightChar('2024-02-04', 17, 0, 2);
            $this->assertSame('甲辰', $ec->getYear());
            $this->assertSame('丙寅', $ec->getMonth());
        }];

        $this->cases[] = ['1986 立夏前后月柱：5-5 壬辰 / 5-6 癸巳', function () {
            $before = $this->eightChar('1986-05-05', 12, 0, 2);
            $after = $this->eightChar('1986-05-06', 12, 0, 2);
            $this->assertSame('壬辰', $before->getMonth());
            $this->assertSame('癸巳', $after->getMonth());
        }];

        $this->cases[] = ['早子时 00:30 日柱按当天', function () {
            $ec = $this->eightChar('1986-05-29', 0, 30, 2);
            $noon = $this->eightChar('1986-05-29', 12, 0, 2);
            $this->assertSame($noon->getDay(), $ec->getDay());
            $this->assertSame('壬子', $ec->getTime());
        }];

        $this->cases[] = ['夏令时起点前 1986-05-04 01:00 非夏令时', function () {
            $this->assertSame(false, TrueSolarUtil::isChinaDst(1986, 5, 4, 1, 0));
        }];

        $this->cases[] = ['夏令时中 1987-07-01 10:00 为夏令时', function () {
            $this->assertSame(true, TrueSolarUtil::isChinaDst(1987, 7, 1, 10, 0));
        }];

        $this->cases[] = ['寿星历 vs Meeus 均时差偏差 < 1 分钟', function () {
            $sx = TrueSolarUtil::equationOfTimeMinutesShouXing(1986, 5, 29, 8, 30);
            $meeus = TrueSolarUtil::equationOfTimeMinutesMeeus(1986, 5, 29, 8, 30);
            if (abs($sx - $meeus) > 1.0) {
                throw new \RuntimeException("偏差过大 sx={$sx} meeus={$meeus}");
            }
        }];

        $this->cases[] = ['1986-05-29 08:30 均时差约 +2.7 分', function () {
            $eot = TrueSolarUtil::equationOfTimeMinutes(1986, 5, 29, 8, 30);
            if ($eot < 2.0 || $eot > 3.5) {
                throw new \RuntimeException("均时差 {$eot} 超出预期");
            }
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
}
