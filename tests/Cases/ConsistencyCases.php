<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\EightChar;
use Lyyteam\HuaxiaLunar\Solar;

/**
 * 命理规则一致性（顺逆、立春换年、流派差异）
 */
final class ConsistencyCases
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
        $this->cases[] = ['阳男阴女顺、阴男阳女逆（批量）', function () {
            $samples = [
                ['1986-05-29', 8, 30, 1],
                ['1986-05-29', 8, 30, 0],
                ['1990-01-15', 10, 0, 1],
                ['1990-01-15', 10, 0, 0],
                ['2000-01-01', 12, 0, 1],
                ['2000-01-01', 12, 0, 0],
            ];
            foreach ($samples as [$bd, $h, $m, $gender]) {
                $ec = $this->eightChar($bd, $h, $m, 2);
                $yun = $ec->getYun($gender, 2);
                $yangYear = $ec->getLunar()->getYearGanIndexExact() % 2 === 0;
                $man = $gender === 1;
                $expectForward = ($yangYear && $man) || (!$yangYear && !$man);
                if ($yun->isForward() !== $expectForward) {
                    throw new \RuntimeException("{$bd} gender={$gender} 顺逆不符合规则");
                }
            }
        }];

        $this->cases[] = ['1984 立春时刻前后年柱切换', function () {
            $before = $this->eightChar('1984-02-04', 23, 18, 2);
            $after = $this->eightChar('1984-02-04', 23, 19, 2);
            $this->assertSame('癸亥', $before->getYear());
            $this->assertSame('甲子', $after->getYear());
        }];

        $this->cases[] = ['晚子时流派仅日柱不同（1995-06-08 23:30）', function () {
            $s1 = $this->eightChar('1995-06-08', 23, 30, 1);
            $s2 = $this->eightChar('1995-06-08', 23, 30, 2);
            $this->assertSame($s1->getYear(), $s2->getYear());
            $this->assertSame($s1->getMonth(), $s2->getMonth());
            $this->assertSame('辛未', $s1->getDay());
            $this->assertSame('庚午', $s2->getDay());
        }];

        $this->cases[] = ['reference  fixtures 顺逆规则', function () {
            $path = __DIR__ . '/../fixtures/bazi_reference.json';
            $fixtures = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            foreach ($fixtures as $case) {
                $ec = $this->eightChar(
                    (string) $case['birthday'],
                    (int) $case['hour'],
                    (int) $case['minute'],
                    (int) $case['daySect']
                );
                $yun = $ec->getYun((int) $case['gender'], (int) $case['yunSect']);
                if ($yun->isForward() !== (bool) $case['yunForward']) {
                    throw new \RuntimeException($case['name'] . ' 顺逆与 fixture 不符');
                }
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
