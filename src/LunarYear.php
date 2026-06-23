<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;
use Lyyteam\HuaxiaLunar\Util\ShouXingUtil;

/**
 * 农历年
 *
 * 表示某一农历年，含干支、闰月、节气儒略日及下属农历月等。
 */
class LunarYear
{
    /**
     * 元（上中下）
     *
     * @var string[]
     */
    public static array $YUAN = ['下', '上', '中'];

    /**
     * 运
     *
     * @var string[]
     */
    public static array $YUN = ['七', '八', '九', '一', '二', '三', '四', '五', '六'];

    /**
     * 农历月名序号映射（冬至起算）
     *
     * @var int[]
     */
    public static array $YMC = [11, 12, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

    /**
     * 置闰11月的年份列表
     *
     * @var int[]
     */
    private static array $LEAP_11 = [75, 94, 170, 265, 322, 398, 469, 553, 583, 610, 678, 735, 754, 773, 849, 887, 936, 1050, 1069, 1126, 1145, 1164, 1183, 1259, 1278, 1308, 1373, 1403, 1441, 1460, 1498, 1555, 1593, 1612, 1631, 1642, 2033, 2128, 2147, 2242, 2614, 2728, 2910, 3062, 3244, 3339, 3616, 3711, 3730, 3825, 4007, 4159, 4197, 4322, 4341, 4379, 4417, 4531, 4599, 4694, 4713, 4789, 4808, 4971, 5085, 5104, 5161, 5180, 5199, 5294, 5305, 5476, 5677, 5696, 5772, 5791, 5848, 5886, 6049, 6068, 6144, 6163, 6258, 6402, 6440, 6497, 6516, 6630, 6641, 6660, 6679, 6736, 6774, 6850, 6869, 6899, 6918, 6994, 7013, 7032, 7051, 7070, 7089, 7108, 7127, 7146, 7222, 7271, 7290, 7309, 7366, 7385, 7404, 7442, 7461, 7480, 7491, 7499, 7594, 7624, 7643, 7662, 7681, 7719, 7738, 7814, 7863, 7882, 7901, 7939, 7958, 7977, 7996, 8034, 8053, 8072, 8091, 8121, 8159, 8186, 8216, 8235, 8254, 8273, 8311, 8330, 8341, 8349, 8368, 8444, 8463, 8474, 8493, 8531, 8569, 8588, 8626, 8664, 8683, 8694, 8702, 8713, 8721, 8751, 8789, 8808, 8816, 8827, 8846, 8884, 8903, 8922, 8941, 8971, 9036, 9066, 9085, 9104, 9123, 9142, 9161, 9180, 9199, 9218, 9256, 9294, 9313, 9324, 9343, 9362, 9381, 9419, 9438, 9476, 9514, 9533, 9544, 9552, 9563, 9571, 9582, 9601, 9639, 9658, 9666, 9677, 9696, 9734, 9753, 9772, 9791, 9802, 9821, 9886, 9897, 9916, 9935, 9954, 9973, 9992];

    /**
     * 置闰12月的年份列表
     *
     * @var int[]
     */
    private static array $LEAP_12 = [37, 56, 113, 132, 151, 189, 208, 227, 246, 284, 303, 341, 360, 379, 417, 436, 458, 477, 496, 515, 534, 572, 591, 629, 648, 667, 697, 716, 792, 811, 830, 868, 906, 925, 944, 963, 982, 1001, 1020, 1039, 1058, 1088, 1153, 1202, 1221, 1240, 1297, 1335, 1392, 1411, 1422, 1430, 1517, 1525, 1536, 1574, 3358, 3472, 3806, 3988, 4751, 4941, 5066, 5123, 5275, 5343, 5438, 5457, 5495, 5533, 5552, 5715, 5810, 5829, 5905, 5924, 6421, 6535, 6793, 6812, 6888, 6907, 7002, 7184, 7260, 7279, 7374, 7556, 7746, 7757, 7776, 7833, 7852, 7871, 7966, 8015, 8110, 8129, 8148, 8224, 8243, 8338, 8406, 8425, 8482, 8501, 8520, 8558, 8596, 8607, 8615, 8645, 8740, 8778, 8835, 8865, 8930, 8960, 8979, 8998, 9017, 9055, 9074, 9093, 9112, 9150, 9188, 9237, 9275, 9332, 9351, 9370, 9408, 9427, 9446, 9457, 9465, 9495, 9560, 9590, 9628, 9647, 9685, 9715, 9742, 9780, 9810, 9818, 9829, 9848, 9867, 9905, 9924, 9943, 9962, 10000];

    /**
     * 农历年对象缓存（fromYear 复用）
     *
     * @var self|null
     */
    private static ?LunarYear $CACHE_YEAR = null;

    /**
     * 农历年
     *
     * @var int
     */
    private int $year;

    /**
     * 天干序号（0–9）
     *
     * @var int
     */
    private int $ganIndex;

    /**
     * 地支序号（0–11）
     *
     * @var int
     */
    private int $zhiIndex;

    /**
     * 农历月列表（含跨年的相邻月）
     *
     * @var LunarMonth[]
     */
    private array $months = [];

    /**
     * 节气儒略日列表
     *
     * @var list<float>
     */
    private array $jieQiJulianDays = [];

    /**
     * 构造农历年对象
     *
     * @param int|float|string $lunarYear 农历年
     */
    public function __construct(int|float|string $lunarYear)
    {
        $lunarYear = (int) $lunarYear;
        $this->year = $lunarYear;
        $offset = $lunarYear - 4;
        $yearGanIndex = $offset % 10;
        $yearZhiIndex = $offset % 12;
        if ($yearGanIndex < 0) {
            $yearGanIndex += 10;
        }
        if ($yearZhiIndex < 0) {
            $yearZhiIndex += 12;
        }
        $this->ganIndex = $yearGanIndex;
        $this->zhiIndex = $yearZhiIndex;
        $this->compute();
    }

    /**
     * 通过农历年初始化（带缓存）
     *
     * @param int|float|string $lunarYear 农历年
     * @return self
     */
    public static function fromYear(int|float|string $lunarYear): self
    {
        if (LunarYear::$CACHE_YEAR == null || LunarYear::$CACHE_YEAR->getYear() != $lunarYear) {
            $y = new LunarYear($lunarYear);
            LunarYear::$CACHE_YEAR = $y;
        } else {
            $y = LunarYear::$CACHE_YEAR;
        }

        return $y;
    }

    /**
     * 获取农历年
     *
     * @return int 农历年
     */
    public function getYear(): int
    {
        return $this->year;
    }

    /**
     * 获取天干序号
     *
     * @return int 0–9
     */
    public function getGanIndex(): int
    {
        return $this->ganIndex;
    }

    /**
     * 获取地支序号
     *
     * @return int 0–11
     */
    public function getZhiIndex(): int
    {
        return $this->zhiIndex;
    }

    /**
     * 获取年天干
     *
     * @return string 天干
     */
    public function getGan(): string
    {
        return LunarUtil::$gan[$this->ganIndex + 1];
    }

    /**
     * 获取年地支
     *
     * @return string 地支
     */
    public function getZhi(): string
    {
        return LunarUtil::$zhi[$this->zhiIndex + 1];
    }

    /**
     * 获取年干支
     *
     * @return string 六十甲子干支
     */
    public function getGanZhi(): string
    {
        return $this->getGan() . $this->getZhi();
    }

    /**
     * 获取节气儒略日列表
     *
     * @return list<float> 儒略日
     */
    public function getJieQiJulianDays(): array
    {
        return $this->jieQiJulianDays;
    }

    /**
     * 获取月份列表（含跨年的相邻月）
     *
     * @return LunarMonth[]
     */
    public function getMonths(): array
    {
        return $this->months;
    }

    /**
     * 获取本农历年的总天数
     *
     * @return int 天数
     */
    public function getDayCount(): int
    {
        $n = 0;
        foreach ($this->months as $m) {
            if ($m->getYear() == $this->year) {
                $n += $m->getDayCount();
            }
        }

        return $n;
    }

    /**
     * 获取本农历年的月份列表
     *
     * @return LunarMonth[]
     */
    public function getMonthsInYear(): array
    {
        $l = [];
        foreach ($this->months as $m) {
            if ($m->getYear() == $this->year) {
                $l[] = $m;
            }
        }

        return $l;
    }

    /**
     * 获取指定农历月
     *
     * @param int $lunarMonth 月，1–12，闰月为负数，如闰 2 月为 -2
     * @return LunarMonth|null 不存在时返回 null
     */
    public function getMonth(int $lunarMonth): ?LunarMonth
    {
        foreach ($this->months as $m) {
            if ($m->getYear() == $this->year && $m->getMonth() == $lunarMonth) {
                return $m;
            }
        }

        return null;
    }

    /**
     * 获取闰月
     *
     * @return int 闰月数字，1=闰 1 月，0=无闰月
     */
    public function getLeapMonth(): int
    {
        foreach ($this->months as $m) {
            if ($m->getYear() == $this->year && $m->isLeap()) {
                return abs($m->getMonth());
            }
        }

        return 0;
    }

    /**
     * 获取几鼠偷粮
     *
     * @return string 如「六鼠偷粮」
     */
    public function getTouLiang(): string
    {
        return $this->getZaoByZhi(0, '几鼠偷粮');
    }

    /**
     * 获取草子几分
     *
     * @return string 如「六分」
     */
    public function getCaoZi(): string
    {
        return $this->getZaoByZhi(0, '草子几分');
    }

    /**
     * 获取几牛耕田
     *
     * @return string 如「六牛耕田」
     */
    public function getGengTian(): string
    {
        return $this->getZaoByZhi(1, '几牛耕田');
    }

    /**
     * 获取花收几分
     *
     * @return string 如「六分」
     */
    public function getHuaShou(): string
    {
        return $this->getZaoByZhi(3, '花收几分');
    }

    /**
     * 获取几龙治水
     *
     * @return string 如「六龙治水」
     */
    public function getZhiShui(): string
    {
        return $this->getZaoByZhi(4, '几龙治水');
    }

    /**
     * 获取几马驮谷
     *
     * @return string 如「六马驮谷」
     */
    public function getTuoGu(): string
    {
        return $this->getZaoByZhi(6, '几马驮谷');
    }

    /**
     * 获取几鸡抢米
     *
     * @return string 如「六鸡抢米」
     */
    public function getQiangMi(): string
    {
        return $this->getZaoByZhi(9, '几鸡抢米');
    }

    /**
     * 获取几姑看蚕
     *
     * @return string 如「六姑看蚕」
     */
    public function getKanCan(): string
    {
        return $this->getZaoByZhi(9, '几姑看蚕');
    }

    /**
     * 获取几屠共猪
     *
     * @return string 如「六屠共猪」
     */
    public function getGongZhu(): string
    {
        return $this->getZaoByZhi(11, '几屠共猪');
    }

    /**
     * 获取甲田几分
     *
     * @return string 如「六分」
     */
    public function getJiaTian(): string
    {
        return $this->getZaoByGan(0, '甲田几分');
    }

    /**
     * 获取几人分饼
     *
     * @return string 如「六人分饼」
     */
    public function getFenBing(): string
    {
        return $this->getZaoByGan(2, '几人分饼');
    }

    /**
     * 获取几日得金
     *
     * @return string 如「六日得金」
     */
    public function getDeJin(): string
    {
        return $this->getZaoByGan(7, '几日得金');
    }

    /**
     * 获取几人几丙
     *
     * @return string 如「六人六丙」
     */
    public function getRenBing(): string
    {
        return $this->getZaoByGan(2, $this->getZaoByZhi(2, '几人几丙'));
    }

    /**
     * 获取几人几锄
     *
     * @return string 如「六人六锄」
     */
    public function getRenChu(): string
    {
        return $this->getZaoByGan(3, $this->getZaoByZhi(2, '几人几锄'));
    }

    /**
     * 获取三元（上元/中元/下元）
     *
     * @return string 如「上元」
     */
    public function getYuan(): string
    {
        return LunarYear::$YUAN[(int)(($this->year + 2696) / 60) % 3] . '元';
    }

    /**
     * 获取九运
     *
     * @return string 如「一运」
     */
    public function getYun(): string
    {
        return LunarYear::$YUN[(int)(($this->year + 2696) / 20) % 9] . '运';
    }

    /**
     * 获取年九星
     *
     * @return NineStar 年九星
     */
    public function getNineStar(): NineStar
    {
        $index = LunarUtil::getJiaZiIndex($this->getGanZhi()) + 1;
        $yuan = intval(($this->year + 2696) / 60) % 3;
        $offset = (62 + $yuan * 3 - $index) % 9;
        if (0 === $offset) {
            $offset = 9;
        }

        return NineStar::fromIndex($offset - 1);
    }

    /**
     * 获取喜神方位
     *
     * @return string 喜神方位，如艮
     */
    public function getPositionXi(): string
    {
        return LunarUtil::$position_xi[$this->ganIndex + 1];
    }

    /**
     * 获取喜神方位描述
     *
     * @return string 如东北
     */
    public function getPositionXiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionXi()];
    }

    /**
     * 获取阳贵神方位
     *
     * @return string 阳贵神方位
     */
    public function getPositionYangGui(): string
    {
        return LunarUtil::$position_yang_gui[$this->ganIndex + 1];
    }

    /**
     * 获取阳贵神方位描述
     *
     * @return string 如东北
     */
    public function getPositionYangGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionYangGui()];
    }

    /**
     * 获取阴贵神方位
     *
     * @return string 阴贵神方位
     */
    public function getPositionYinGui(): string
    {
        return LunarUtil::$position_yin_gui[$this->ganIndex + 1];
    }

    /**
     * 获取阴贵神方位描述
     *
     * @return string 如东北
     */
    public function getPositionYinGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionYinGui()];
    }

    /**
     * 获取福神方位
     *
     * @param int $sect 流派，可选 1 或 2（默认流派 2）
     * @return string 福神方位，如艮
     */
    public function getPositionFu(int $sect = 2): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;

        return $fu[$this->ganIndex + 1];
    }

    /**
     * 获取福神方位
     *
     * @param int $sect 流派，可选 1 或 2
     * @return string 福神方位，如艮
     * @deprecated 1.4.1 已废弃，请使用 getPositionFu 方法
     */
    public function getPositionFuBySect(int $sect): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;

        return $fu[$this->ganIndex + 1];
    }

    /**
     * 获取福神方位描述
     *
     * @param int $sect 流派，可选 1 或 2（默认流派 2）
     * @return string 福神方位描述，如东北
     */
    public function getPositionFuDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getPositionFu($sect)];
    }

    /**
     * 获取福神方位描述
     *
     * @param int $sect 流派，可选 1 或 2
     * @return string 福神方位描述，如东北
     * @deprecated 1.4.1 已废弃，请使用 getPositionFuDesc 方法
     */
    public function getPositionFuDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getPositionFu($sect)];
    }

    /**
     * 获取财神方位
     *
     * @return string 财神方位
     */
    public function getPositionCai(): string
    {
        return LunarUtil::$position_cai[$this->ganIndex + 1];
    }

    /**
     * 获取财神方位描述
     *
     * @return string 如东北
     */
    public function getPositionCaiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionCai()];
    }

    /**
     * 获取太岁方位
     *
     * @return string 太岁方位
     */
    public function getPositionTaiSui(): string
    {
        return LunarUtil::$position_tai_sui_year[$this->zhiIndex];
    }

    /**
     * 获取太岁方位描述
     *
     * @return string 如东北
     */
    public function getPositionTaiSuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionTaiSui()];
    }

    /**
     * 农历年推移
     *
     * @param int $n 推移年数（负数为倒推）
     * @return self 目标农历年
     */
    public function next(int $n): self
    {
        return LunarYear::fromYear($this->year + $n);
    }

    /**
     * 按天干推算年兆（几/甲/日等占位符替换）
     *
     * @param int $index 天干序号（0–9）
     * @param string $name 兆名模板，含「几」占位符
     * @return string 替换后的兆名
     */
    protected function getZaoByGan(int $index, string $name): string
    {
        $month = $this->getMonth(1);
        if (null == $month) {
            return '';
        }
        $offset = $index - Solar::fromJulianDay($month->getFirstJulianDay())->getLunar()->getDayGanIndex();
        if ($offset < 0) {
            $offset += 10;
        }

        return preg_replace('/几/', LunarUtil::$number[$offset + 1], $name, 1);
    }

    /**
     * 按地支推算年兆（几/甲/日等占位符替换）
     *
     * @param int $index 地支序号（0–11）
     * @param string $name 兆名模板，含「几」占位符
     * @return string 替换后的兆名
     */
    protected function getZaoByZhi(int $index, string $name): string
    {
        $month = $this->getMonth(1);
        if (null == $month) {
            return '';
        }
        $offset = $index - Solar::fromJulianDay($month->getFirstJulianDay())->getLunar()->getDayZhiIndex();
        if ($offset < 0) {
            $offset += 12;
        }

        return preg_replace('/几/', LunarUtil::$number[$offset + 1], $name, 1);
    }

    /**
     * 计算节气儒略日及农历月列表
     */
    private function compute(): void
    {
        // 节气
        $jq = [];
        // 合朔，即每月初一
        $hs = [];
        // 每月天数(长度15)
        $dayCounts = [];
        $months = [];

        $currentYear = $this->year;
        $jd = floor(($currentYear - 2000) * 365.2422 + 180);
        // 355是2000.12冬至，得到较靠近jd的冬至估计值
        $w = floor(($jd - 355 + 183) / 365.2422) * 365.2422 + 355;
        if (ShouXingUtil::calcQi($w) > $jd) {
            $w -= 365.2422;
        }
        // 25个节气时刻(北京时间)，从冬至开始到下一个冬至以后
        for ($i = 0; $i < 26; $i++) {
            $jq[] = ShouXingUtil::calcQi($w + 15.2184 * $i);
        }
        // 从上年的大雪到下年的立春
        for ($i = 0, $j = count(Lunar::$JIE_QI_IN_USE); $i < $j; $i++) {
            if ($i == 0) {
                $jd = ShouXingUtil::qiAccurate2($jq[0] - 15.2184);
            } else if ($i <= 26) {
                $jd = ShouXingUtil::qiAccurate2($jq[$i - 1]);
            } else {
                $jd = ShouXingUtil::qiAccurate2($jq[25] + 15.2184 * ($i - 26));
            }
            $this->jieQiJulianDays[] = $jd + Solar::$J2000;
        }

        // 冬至前的初一，今年首朔的日月黄经差w
        $w = ShouXingUtil::calcShuo($jq[0]);
        if ($w > $jq[0]) {
            $w -= 29.53;
        }
        // 递推每月初一
        for ($i = 0; $i < 16; $i++) {
            $hs[] = ShouXingUtil::calcShuo($w + 29.5306 * $i);
        }
        // 每月
        for ($i = 0; $i < 15; $i++) {
            $dayCounts[] = intval($hs[$i + 1] - $hs[$i]);
            $months[] = $i;
        }

        $prevYear = $currentYear - 1;
        $leapIndex = 16;
        if (in_array($currentYear, self::$LEAP_11)) {
            $leapIndex = 13;
        } else if (in_array($currentYear, self::$LEAP_12)) {
            $leapIndex = 14;
        } else if ($hs[13] <= $jq[24]) {
            $i = 1;
            while ($hs[$i + 1] > $jq[2 * $i] && $i < 13) {
                $i++;
            }
            $leapIndex = $i;
        }
        for ($i = $leapIndex; $i < 15; $i++) {
            $months[$i] -= 1;
        }

        $fm = -1;
        $index = -1;
        $y = $prevYear;
        for ($i = 0; $i < 15; $i++) {
            $dm = $hs[$i] + Solar::$J2000;
            $v2 = $months[$i];
            $mc = self::$YMC[$v2 % 12];
            if (1724360 <= $dm && $dm < 1729794) {
                $mc = self::$YMC[($v2 + 1) % 12];
            } else if (1807724 <= $dm && $dm < 1808699) {
                $mc = self::$YMC[($v2 + 1) % 12];
            } else if ($dm == 1729794 || $dm == 1808699) {
                $mc = 12;
            }
            if ($fm == -1) {
                $fm = $mc;
                $index = $mc;
            }
            if ($mc < $fm) {
                $y += 1;
                $index = 1;
            }
            $fm = $mc;
            if ($i == $leapIndex) {
                $mc = -$mc;
            } else if ($dm == 1729794 || $dm == 1808699) {
                $mc = -11;
            }
            $this->months[] = new LunarMonth($y, $mc, $dayCounts[$i], $hs[$i] + Solar::$J2000, $index);
            $index++;
        }
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 如 2024
     */
    public function toString(): string
    {
        return $this->year . '';
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 如 2024年
     */
    public function toFullString(): string
    {
        return $this->year . '年';
    }

    /**
     * 魔术方法：转为字符串
     *
     * @return string 年份字符串
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
