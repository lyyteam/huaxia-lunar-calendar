<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\EightChar;
use Lyyteam\HuaxiaLunar\Solar;

/**
 * 权威对照用例（fixtures/bazi_reference.json）
 */
final class ReferenceCases
{
    /** @var list<array<string,mixed>> */
    private array $fixtures;

    public function __construct()
    {
        $path = __DIR__ . '/../fixtures/bazi_reference.json';
        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException("无法读取 {$path}");
        }
        $this->fixtures = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    public function run(): int
    {
        $failed = 0;
        foreach ($this->fixtures as $case) {
            try {
                $this->assertCase($case);
                echo '  ✓ ' . $case['name'] . "\n";
            } catch (\Throwable $e) {
                $failed++;
                echo '  ✗ ' . $case['name'] . "\n    " . $e->getMessage() . "\n";
            }
        }

        return $failed;
    }

    /**
     * @param array<string,mixed> $case
     */
    private function assertCase(array $case): void
    {
        $ec = $this->eightChar(
            (string) $case['birthday'],
            (int) $case['hour'],
            (int) $case['minute'],
            (int) $case['daySect']
        );
        $this->assertSame($case['year'], $ec->getYear(), '年柱');
        $this->assertSame($case['month'], $ec->getMonth(), '月柱');
        $this->assertSame($case['day'], $ec->getDay(), '日柱');
        $this->assertSame($case['time'], $ec->getTime(), '时柱');

        $yun = $ec->getYun((int) $case['gender'], (int) $case['yunSect']);
        $this->assertSame((bool) $case['yunForward'], $yun->isForward(), '顺逆');
        $this->assertSame((int) $case['startYear'], $yun->getStartYear(), '起运年');
        $this->assertSame((int) $case['startMonth'], $yun->getStartMonth(), '起运月');
        $this->assertSame((int) $case['startDay'], $yun->getStartDay(), '起运天');
        $this->assertSame((string) $case['startSolar'], $yun->getStartSolar()->toYmd(), '起运公历');

        $daYun = $yun->getDaYunBy(2);
        $this->assertSame((string) $case['firstDaYun'], $daYun[1]->getGanZhi(), '第一步大运');
    }

    private function eightChar(string $birthday, int $hour, int $minute, int $sect): EightChar
    {
        [$y, $m, $d] = array_map('intval', explode('-', $birthday));
        $ec = Solar::fromYmdHms($y, $m, $d, $hour, $minute, 0)->getLunar()->getEightChar();
        $ec->setSect($sect);

        return $ec;
    }

    private function assertSame(mixed $expected, mixed $actual, string $field): void
    {
        if ($expected !== $actual) {
            throw new \RuntimeException("{$field} 期望 {$expected}，实际 {$actual}");
        }
    }
}
