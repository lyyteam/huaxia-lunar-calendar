<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Util;

use InvalidArgumentException;

/**
 * 中国城市经度库
 *
 * 用于真太阳时计算、出生地经度查找；支持城市中文名、英文名及别名模糊匹配。
 */
final class CityLongitudeUtil
{
    /**
     * 内置城市数据
     *
     * 键为城市英文标识；每项含经度 lon、纬度 lat、中文 label、别名 aliases。
     *
     * @var array<string, array{lon:float,lat:float,label:string,aliases:list<string>}>
     */
    private const CITIES = [
        'beijing' => ['lon' => 116.40, 'lat' => 39.90, 'label' => '北京', 'aliases' => ['北京市', 'beijing', 'peking']],
        'shanghai' => ['lon' => 121.47, 'lat' => 31.23, 'label' => '上海', 'aliases' => ['上海市', 'shanghai']],
        'guangzhou' => ['lon' => 113.26, 'lat' => 23.13, 'label' => '广州', 'aliases' => ['广州市', 'guangzhou', 'canton']],
        'shenzhen' => ['lon' => 114.05, 'lat' => 22.55, 'label' => '深圳', 'aliases' => ['深圳市', 'shenzhen']],
        'chengdu' => ['lon' => 104.06, 'lat' => 30.67, 'label' => '成都', 'aliases' => ['成都市', 'chengdu']],
        'xian' => ['lon' => 108.94, 'lat' => 34.26, 'label' => '西安', 'aliases' => ['西安市', 'xian', 'xi\'an']],
        'chongqing' => ['lon' => 106.55, 'lat' => 29.56, 'label' => '重庆', 'aliases' => ['重庆市', 'chongqing']],
        'tianjin' => ['lon' => 117.20, 'lat' => 39.08, 'label' => '天津', 'aliases' => ['天津市', 'tianjin']],
        'hangzhou' => ['lon' => 120.15, 'lat' => 30.25, 'label' => '杭州', 'aliases' => ['杭州市', 'hangzhou']],
        'nanjing' => ['lon' => 118.78, 'lat' => 32.04, 'label' => '南京', 'aliases' => ['南京市', 'nanjing']],
        'wuhan' => ['lon' => 114.30, 'lat' => 30.59, 'label' => '武汉', 'aliases' => ['武汉市', 'wuhan']],
        'urumqi' => ['lon' => 87.62, 'lat' => 43.83, 'label' => '乌鲁木齐', 'aliases' => ['乌鲁木齐市', 'urumqi']],
        'harbin' => ['lon' => 126.63, 'lat' => 45.75, 'label' => '哈尔滨', 'aliases' => ['哈尔滨市', 'harbin']],
        'kunming' => ['lon' => 103.82, 'lat' => 25.04, 'label' => '昆明', 'aliases' => ['昆明市', 'kunming']],
        'shenyang' => ['lon' => 123.43, 'lat' => 41.80, 'label' => '沈阳', 'aliases' => ['沈阳市', 'shenyang']],
        'changsha' => ['lon' => 112.94, 'lat' => 28.23, 'label' => '长沙', 'aliases' => ['长沙市', 'changsha']],
        'zhengzhou' => ['lon' => 113.62, 'lat' => 34.75, 'label' => '郑州', 'aliases' => ['郑州市', 'zhengzhou']],
        'jinan' => ['lon' => 117.00, 'lat' => 36.65, 'label' => '济南', 'aliases' => ['济南市', 'jinan']],
        'fuzhou' => ['lon' => 119.30, 'lat' => 26.08, 'label' => '福州', 'aliases' => ['福州市', 'fuzhou']],
        'xiamen' => ['lon' => 118.10, 'lat' => 24.48, 'label' => '厦门', 'aliases' => ['厦门市', 'xiamen']],
        'nanning' => ['lon' => 108.37, 'lat' => 22.82, 'label' => '南宁', 'aliases' => ['南宁市', 'nanning']],
        'haikou' => ['lon' => 110.32, 'lat' => 20.03, 'label' => '海口', 'aliases' => ['海口市', 'haikou']],
        'lhasa' => ['lon' => 91.11, 'lat' => 29.65, 'label' => '拉萨', 'aliases' => ['拉萨市', 'lhasa']],
        'taipei' => ['lon' => 121.56, 'lat' => 25.04, 'label' => '台北', 'aliases' => ['台北市', 'taipei']],
        'hongkong' => ['lon' => 114.17, 'lat' => 22.32, 'label' => '香港', 'aliases' => ['香港', 'hong kong', 'hongkong']],
        'macau' => ['lon' => 113.54, 'lat' => 22.20, 'label' => '澳门', 'aliases' => ['澳门', 'macau', 'macao']],
        'suzhou' => ['lon' => 120.62, 'lat' => 31.30, 'label' => '苏州', 'aliases' => ['苏州市', 'suzhou']],
        'qingdao' => ['lon' => 120.38, 'lat' => 36.07, 'label' => '青岛', 'aliases' => ['青岛市', 'qingdao']],
        'dalian' => ['lon' => 121.62, 'lat' => 38.92, 'label' => '大连', 'aliases' => ['大连市', 'dalian']],
        'changchun' => ['lon' => 125.32, 'lat' => 43.82, 'label' => '长春', 'aliases' => ['长春市', 'changchun']],
        'taiyuan' => ['lon' => 112.55, 'lat' => 37.87, 'label' => '太原', 'aliases' => ['太原市', 'taiyuan']],
        'hefei' => ['lon' => 117.28, 'lat' => 31.86, 'label' => '合肥', 'aliases' => ['合肥市', 'hefei']],
        'nanchang' => ['lon' => 115.89, 'lat' => 28.68, 'label' => '南昌', 'aliases' => ['南昌市', 'nanchang']],
        'guiyang' => ['lon' => 106.63, 'lat' => 26.65, 'label' => '贵阳', 'aliases' => ['贵阳市', 'guiyang']],
        'lanzhou' => ['lon' => 103.83, 'lat' => 36.06, 'label' => '兰州', 'aliases' => ['兰州市', 'lanzhou']],
        'hohhot' => ['lon' => 111.75, 'lat' => 40.84, 'label' => '呼和浩特', 'aliases' => ['呼和浩特市', 'hohhot']],
        'yinchuan' => ['lon' => 106.23, 'lat' => 38.49, 'label' => '银川', 'aliases' => ['银川市', 'yinchuan']],
        'xining' => ['lon' => 101.78, 'lat' => 36.62, 'label' => '西宁', 'aliases' => ['西宁市', 'xining']],
    ];

    /**
     * 获取经度下拉预设选项
     *
     * 首项为北京时间基准（120°E），其余为各城市经度（保留两位小数，跳过与 120 重复项）。
     *
     * @return array<string, string> 经度字符串 => 显示标签
     */
    public static function presets(): array
    {
        $rows = ['120' => '北京 / 北京时间基准（120°E）'];
        foreach (self::CITIES as $city) {
            $lon = (string)round($city['lon'], 2);
            if ($lon === '120') {
                continue;
            }
            $rows[$lon] = $city['label'] . '（' . $lon . '°E）';
        }

        return $rows;
    }

    /**
     * 获取所有中文城市名（含别名）
     *
     * 仅收集 aliases 中以汉字开头的条目，去重后返回。
     *
     * @return list<string>
     */
    public static function allLabels(): array
    {
        $labels = [];
        foreach (self::CITIES as $city) {
            $labels[] = $city['label'];
            foreach ($city['aliases'] as $alias) {
                if (preg_match('/^[\x{4e00}-\x{9fff}]/u', $alias)) {
                    $labels[] = $alias;
                }
            }
        }

        return array_values(array_unique($labels));
    }

    /**
     * 按城市名或别名解析经纬度
     *
     * 忽略大小写，自动去除「市」字与空格；支持完全匹配及包含匹配。
     *
     * @param string $query 城市名、别名或关键词
     * @return array{longitude:float,latitude:float,label:string,matched:string}|null 匹配成功返回经纬度与命中名称，否则 null
     */
    public static function resolve(string $query): ?array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return null;
        }
        $q = str_replace(['市', ' '], '', $q);

        foreach (self::CITIES as $city) {
            $candidates = array_merge([$city['label']], $city['aliases']);
            foreach ($candidates as $name) {
                $n = mb_strtolower(str_replace(['市', ' '], '', $name));
                if ($n === $q || str_contains($n, $q) || str_contains($q, $n)) {
                    return [
                        'longitude' => $city['lon'],
                        'latitude' => $city['lat'],
                        'label' => $city['label'],
                        'matched' => $name,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * 由 GPS 坐标构造经度信息
     *
     * 经纬度保留两位小数；超出有效范围时抛出异常。
     *
     * @param float $latitude 纬度（-90 ~ 90）
     * @param float $longitude 经度（-180 ~ 180）
     * @return array{longitude:float,latitude:float,label:string}
     * @throws InvalidArgumentException 经纬度超出有效范围
     */
    public static function fromCoordinates(float $latitude, float $longitude): array
    {
        if ($longitude < -180 || $longitude > 180 || $latitude < -90 || $latitude > 90) {
            throw new InvalidArgumentException('经纬度超出有效范围');
        }

        return [
            'longitude' => round($longitude, 2),
            'latitude' => round($latitude, 2),
            'label' => sprintf('GPS（%.2f°E, %.2f°N）', $longitude, $latitude),
        ];
    }
}
