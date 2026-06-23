<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Util\JieQiTableUtil;

/**
 * 合并锚点 fixture（HKO + 秒级天文历，见 tests/fixtures/published_jieqi_anchors.json）
 */
final class PublishedAnchorsCases
{
    private const FIXTURE = __DIR__ . '/../fixtures/published_jieqi_anchors.json';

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
        $this->cases[] = ['合并锚点批量对照', function () {
            if (!is_file(self::FIXTURE)) {
                throw new \RuntimeException(
                    '缺少 published_jieqi_anchors.json（tests/fixtures/）'
                );
            }
            /** @var array{anchors:list<array<string,mixed>>} $payload */
            $payload = json_decode((string) file_get_contents(self::FIXTURE), true, 512, JSON_THROW_ON_ERROR);
            $hko = 0;
            $pmo = 0;
            foreach ($payload['anchors'] as $anchor) {
                $name = (string) $anchor['name'];
                $year = (int) $anchor['year'];
                $month = (int) $anchor['month'];
                $tol = (int) ($anchor['toleranceSeconds'] ?? 60);
                $table = JieQiTableUtil::tableForMonth($year, $month);
                $ours = JieQiTableUtil::resolveTerm($table, $name, $year, $month)->toYmdHms();
                $expected = (string) $anchor['datetime'];
                $delta = abs(strtotime(str_replace('-', '/', $expected)) - strtotime(str_replace('-', '/', $ours)));
                if ($delta > $tol) {
                    throw new \RuntimeException(
                        "{$anchor['source']} {$name} {$expected} vs {$ours} 差 {$delta}s > {$tol}s"
                    );
                }
                if (($anchor['source'] ?? '') === 'HKO') {
                    $hko++;
                } else {
                    $pmo++;
                }
            }
            if ($hko < 100 || $pmo < 3) {
                throw new \RuntimeException("锚点数量异常 HKO={$hko} PMO={$pmo}");
            }
            echo "    （HKO {$hko} + 秒级 {$pmo} = " . ($hko + $pmo) . " 条）\n";
        }];
    }
}
