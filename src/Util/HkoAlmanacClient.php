<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Util;

use Exception;
use RuntimeException;
use SimpleXMLElement;

/**
 * 香港天文台二十四节气 XML 客户端
 *
 * 从 HKO 机器可读 XML 获取香港时间的二十四节气时刻。
 */
final class HkoAlmanacClient
{
    /**
     * 节气 XML 下载地址模板（%d 为年份）
     *
     * @var string
     */
    private const BASE_URL = 'https://www.hko.gov.hk/tc/gts/astronomy/data/files/24SolarTerms_%d.xml';

    /**
     * XML 中节气节点顺序（与 HKO 文件一致，共 24 项）
     *
     * @var list<string>
     */
    public const JIE_QI_ORDER = [
        '小寒', '大寒', '立春', '雨水', '惊蛰', '春分', '清明', '谷雨',
        '立夏', '小满', '芒种', '夏至', '小暑', '大暑', '立秋', '处暑',
        '白露', '秋分', '寒露', '霜降', '立冬', '小雪', '大雪', '冬至',
    ];

    /**
     * 下载并解析指定年份的二十四节气
     *
     * @param int $year 公历年份
     * @return list<array{name:string,datetime:string,year:int,month:int,day:int,hour:int,minute:int}>
     * @throws RuntimeException 下载失败或 XML 解析/校验失败
     */
    public static function fetchYear(int $year): array
    {
        $url = sprintf(self::BASE_URL, $year);
        $context = stream_context_create([
            'http' => [
                'timeout' => 15,
                'header' => "User-Agent: huaxia-lunar-calendar/1.0\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $xml = @file_get_contents($url, false, $context);
        if ($xml === false) {
            throw new RuntimeException("无法下载 HKO 节气数据：{$year}");
        }

        return self::parseXml($xml, $year);
    }

    /**
     * 解析 HKO 节气 XML 文本
     *
     * 按 {@see JIE_QI_ORDER} 顺序读取 Data 节点，组装为香港时间的节气时刻列表。
     *
     * @param string $xml 原始 XML 字符串
     * @param int $year 公历年份（用于补全 datetime 与返回字段）
     * @return list<array{name:string,datetime:string,year:int,month:int,day:int,hour:int,minute:int}>
     * @throws RuntimeException XML 格式错误、时间格式异常或节气条数不足 24 条
     */
    public static function parseXml(string $xml, int $year): array
    {
        try {
            $doc = new SimpleXMLElement($xml);
        } catch (Exception $e) {
            throw new RuntimeException("HKO {$year} 节气 XML 解析失败：" . $e->getMessage(), 0, $e);
        }

        $rows = [];
        $i = 0;
        foreach ($doc->Data as $node) {
            if ($i >= count(self::JIE_QI_ORDER)) {
                break;
            }
            $month = (int)$node->M;
            $day = (int)$node->D;
            $hm = (string)$node->hm;
            if (!preg_match('/^(\d{1,2}):(\d{2})$/', $hm, $m)) {
                throw new RuntimeException("HKO 时间格式异常：{$hm}");
            }
            $hour = (int)$m[1];
            $minute = (int)$m[2];
            $name = self::JIE_QI_ORDER[$i];
            $rows[] = [
                'name' => $name,
                'datetime' => sprintf('%04d-%02d-%02d %02d:%02d:00', $year, $month, $day, $hour, $minute),
                'year' => $year,
                'month' => $month,
                'day' => $day,
                'hour' => $hour,
                'minute' => $minute,
            ];
            $i++;
        }
        if (count($rows) !== 24) {
            throw new RuntimeException("HKO {$year} 节气条数不足：" . count($rows));
        }

        return $rows;
    }
}
