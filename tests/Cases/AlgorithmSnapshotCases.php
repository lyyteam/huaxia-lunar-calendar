<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;

/**
 * 算法快照回归：500 组确定性种子 SHA256，防无意改动（非手工对照）
 */
final class AlgorithmSnapshotCases
{
    private const CASE_COUNT = 500;
    private const SNAPSHOT_FILE = __DIR__ . '/../fixtures/algorithm_snapshot.sha256';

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
        $this->cases[] = ['500 组算法快照 SHA256 一致', function () {
            if (!is_file(self::SNAPSHOT_FILE)) {
                throw new \RuntimeException(
                    '缺少 algorithm_snapshot.sha256（tests/fixtures/）'
                );
            }
            $expected = trim((string) file_get_contents(self::SNAPSHOT_FILE));
            $actual = $this->computeHash();
            if ($expected !== $actual) {
                throw new \RuntimeException(
                    "快照不匹配\n    期望 {$expected}\n    实际 {$actual}\n"
                    . '    若为有意的算法修正，请重新生成快照'
                );
            }
        }];

        $this->cases[] = ['快照载荷可重复计算', function () {
            $a = $this->computeHash();
            $b = $this->computeHash();
            if ($a !== $b) {
                throw new \RuntimeException('同一输入两次哈希不一致');
            }
        }];
    }

    public function computeHash(): string
    {
        $lines = [];
        for ($i = 0; $i < self::CASE_COUNT; $i++) {
            $lines[] = $this->caseLine($i);
        }

        return hash('sha256', implode("\n", $lines));
    }

    private function caseLine(int $i): string
    {
        $y = 1940 + ($i * 13) % 80;
        $m = 1 + ($i * 7) % 12;
        $maxDay = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        $d = 1 + ($i * 11) % $maxDay;
        $h = ($i * 5) % 24;
        $min = ($i * 17) % 60;
        $gender = $i % 2;
        $daySect = ($i % 3 === 0) ? 1 : 2;
        $yunSect = ($i % 5 === 0) ? 1 : 2;

        $ec = Solar::fromYmdHms($y, $m, $d, $h, $min, 0)->getLunar()->getEightChar();
        $ec->setSect($daySect);
        $yun = $ec->getYun($gender, $yunSect);
        $dy = $yun->getDaYunBy(3);

        return implode('|', [
            $y,
            $m,
            $d,
            $h,
            $min,
            $gender,
            $daySect,
            $yunSect,
            $ec->getYear(),
            $ec->getMonth(),
            $ec->getDay(),
            $ec->getTime(),
            $yun->isForward() ? '1' : '0',
            $yun->getStartYear(),
            $yun->getStartMonth(),
            $yun->getStartDay(),
            $yun->getStartSolar()->toYmd(),
            $dy[1]->getGanZhi(),
            $dy[2]->getGanZhi(),
        ]);
    }
}
