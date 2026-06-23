<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Util;

use Lyyteam\HuaxiaLunar\Solar;
use RuntimeException;

/**
 * 节气表查询工具
 *
 * 封装农历节气表的读取与匹配，处理「冬至」与 DONG_ZHI 双键别名。
 */
final class JieQiTableUtil
{
    /**
     * 二十四节气顺序（小寒起，与 HKO {@see HkoAlmanacClient::JIE_QI_ORDER} 一致）
     *
     * @var list<string>
     */
    public const ORDER = [
        '小寒', '大寒', '立春', '雨水', '惊蛰', '春分', '清明', '谷雨',
        '立夏', '小满', '芒种', '夏至', '小暑', '大暑', '立秋', '处暑',
        '白露', '秋分', '寒露', '霜降', '立冬', '小雪', '大雪', '冬至',
    ];

    /**
     * 在节气表中解析指定年月的目标节气
     *
     * 「冬至」会依次尝试 DONG_ZHI、冬至 两个键；其余节气按中文名匹配。
     *
     * @param array<string, Solar> $table 节气表（键为节气名或常量名，值为公历时刻）
     * @param string $name 节气中文名
     * @param int $year 公历年份
     * @param int $month 公历月份（1-12）
     * @return Solar 匹配到的节气交接公历时刻
     * @throws RuntimeException 指定年月未找到该节气
     */
    public static function resolveTerm(array $table, string $name, int $year, int $month): Solar
    {
        $keys = $name === '冬至' ? ['DONG_ZHI', '冬至'] : [$name];
        foreach ($keys as $key) {
            if (!isset($table[$key])) {
                continue;
            }
            $solar = $table[$key];
            if ($solar->getYear() === $year && $solar->getMonth() === $month) {
                return $solar;
            }
        }

        throw new RuntimeException("未找到 {$year}-{$month} 的 {$name} 节气");
    }

    /**
     * 获取指定年月的节气表
     *
     * 以当月 15 日的农历对象作为锚点，返回该月上下文内的节气交接表。
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1-12，超出范围会自动钳制）
     * @return array<string, Solar> 节气名 => 公历交接时刻
     */
    public static function tableForMonth(int $year, int $month): array
    {
        return Solar::fromYmd($year, max(1, min(12, $month)), 15)->getLunar()->getJieQiTable();
    }
}
