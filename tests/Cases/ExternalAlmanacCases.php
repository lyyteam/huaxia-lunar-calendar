<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Tests\Cases;

use Lyyteam\HuaxiaLunar\Solar;
use Lyyteam\HuaxiaLunar\Util\HkoAlmanacClient;
use Lyyteam\HuaxiaLunar\Util\JieQiTableUtil;

/**
 * 香港天文台节气对照（fixtures 见 tests/fixtures/hko_jieqi/）
 */
final class ExternalAlmanacCases
{
    private const FIXTURE_DIR = __DIR__ . '/../fixtures/hko_jieqi';
    private const TOLERANCE_SECONDS = 60;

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
        $this->cases[] = ['本地 HKO fixtures 与库节气（分钟级容差）', function () {
            $files = glob(self::FIXTURE_DIR . '/*.json');
            if ($files === false || $files === []) {
                throw new \RuntimeException(
                    '无 HKO fixture（tests/fixtures/hko_jieqi/）'
                );
            }
            $total = 0;
            foreach ($files as $file) {
                $payload = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
                $year = (int) $payload['year'];
                foreach ($payload['terms'] as $term) {
                    $name = (string) $term['name'];
                    $ty = (int) $term['year'];
                    $tm = (int) $term['month'];
                    $table = JieQiTableUtil::tableForMonth($ty, $tm);
                    $ours = JieQiTableUtil::resolveTerm($table, $name, $ty, $tm);
                    $hkoTs = strtotime(str_replace('-', '/', (string) $term['datetime']));
                    $ourTs = strtotime(str_replace('-', '/', $ours->toYmdHms()));
                    $delta = abs($hkoTs - $ourTs);
                    if ($delta > self::TOLERANCE_SECONDS) {
                        throw new \RuntimeException(
                            "{$year} {$name} HKO={$term['datetime']} 本库={$ours->toYmdHms()} 差 {$delta} 秒"
                        );
                    }
                    $total++;
                }
            }
            if ($total < 24) {
                throw new \RuntimeException("对照条数过少：{$total}");
            }
        }];

        $this->cases[] = ['2024 立春 HKO 16:27 vs 本库秒级', function () {
            $path = self::FIXTURE_DIR . '/2024.json';
            if (!is_file($path)) {
                throw new \RuntimeException('缺少 2024.json fixture');
            }
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $lichun = null;
            foreach ($payload['terms'] as $term) {
                if ($term['name'] === '立春') {
                    $lichun = (string) $term['datetime'];
                    break;
                }
            }
            $ours = JieQiTableUtil::resolveTerm(
                JieQiTableUtil::tableForMonth(2024, 2),
                '立春',
                2024,
                2
            )->toYmdHms();
            $delta = abs(strtotime(str_replace('-', '/', $lichun)) - strtotime(str_replace('-', '/', $ours)));
            if ($delta > self::TOLERANCE_SECONDS) {
                throw new \RuntimeException("2024 立春偏差 {$delta} 秒，HKO={$lichun} 本库={$ours}");
            }
        }];

        $this->cases[] = ['HKO XML 解析器 24 条完整性', function () {
            $path = self::FIXTURE_DIR . '/2024.json';
            if (!is_file($path)) {
                throw new \RuntimeException('缺少 2024.json fixture');
            }
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $xmlUrl = $payload['url'] ?? '';
            if ($xmlUrl === '') {
                throw new \RuntimeException('fixture 缺少 url');
            }
            $context = stream_context_create(['http' => ['timeout' => 15]]);
            $xml = @file_get_contents($xmlUrl, false, $context);
            if ($xml === false) {
                echo "    （跳过：网络不可用）\n";
                return;
            }
            $parsed = HkoAlmanacClient::parseXml($xml, 2024);
            if (count($parsed) !== 24) {
                throw new \RuntimeException('在线 XML 解析条数异常');
            }
        }];
    }
}
