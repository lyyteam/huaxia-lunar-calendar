<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;

/**
 * 120 组程序化四柱+起运快照（SHA256 防回归）
 */
final class GeneratedBaziReferenceCases
{
    private const CASE_COUNT = 120;
    private const SNAPSHOT_FILE = __DIR__ . '/../fixtures/bazi_generated.sha256';

    public function run(): int
    {
        try {
            if (!is_file(self::SNAPSHOT_FILE)) {
                throw new \RuntimeException(
                    '缺少 bazi_generated.sha256，请运行 generate_bazi_reference.php'
                );
            }
            $expected = trim((string) file_get_contents(self::SNAPSHOT_FILE));
            $actual = $this->computeHash();
            if ($expected !== $actual) {
                throw new \RuntimeException(
                    "快照不匹配\n    期望 {$expected}\n    实际 {$actual}"
                );
            }
            echo '  ✓ ' . self::CASE_COUNT . " 组四柱+起运程序化快照 SHA256 一致\n";

            return 0;
        } catch (\Throwable $e) {
            echo '  ✗ 程序化四柱快照' . "\n    {$e->getMessage()}\n";

            return 1;
        }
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
        $y = 1965 + ($i * 11) % 45;
        $m = 1 + ($i * 5) % 12;
        $maxDay = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        $d = 1 + ($i * 7) % $maxDay;
        $h = ($i * 3 + 1) % 24;
        $min = ($i * 13) % 60;
        $gender = $i % 2;
        $daySect = ($i % 4 === 0) ? 1 : 2;
        $yunSect = ($i % 6 === 0) ? 1 : 2;

        $ec = Solar::fromYmdHms($y, $m, $d, $h, $min, 0)->getLunar()->getEightChar();
        $ec->setSect($daySect);
        $yun = $ec->getYun($gender, $yunSect);
        $dy = $yun->getDaYunBy(2);

        return implode('|', [
            $y, $m, $d, $h, $min, $gender, $daySect, $yunSect,
            $ec->getYear(), $ec->getMonth(), $ec->getDay(), $ec->getTime(),
            $yun->isForward() ? '1' : '0',
            $yun->getStartYear(), $yun->getStartMonth(), $yun->getStartDay(),
            $yun->getStartSolar()->toYmd(),
            $dy[1]->getGanZhi(),
        ]);
    }
}
