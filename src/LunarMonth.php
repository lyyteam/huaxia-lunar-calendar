<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 农历月
 *
 * 表示某一农历年的一个月份（含闰月），含天数、初一儒略日及月柱干支等派生信息。
 */
class LunarMonth
{
    /**
     * 农历年
     *
     * @var int
     */
    private int $year;

    /**
     * 农历月（1–12，闰月为负数，如闰二月为 -2）
     *
     * @var int
     */
    private int $month;

    /**
     * 天数（大月 30 天，小月 29 天）
     *
     * @var int
     */
    private int $dayCount;

    /**
     * 初一的儒略日
     *
     * @var float
     */
    private float $firstJulianDay;

    /**
     * 年内月序（从正月起计，1 为正月）
     *
     * @var int
     */
    private int $index;

    /**
     * 月地支下标（0–11）
     *
     * @var int
     */
    private int $zhiIndex;

    /**
     * 构造农历月对象（内部使用，由 LunarYear 创建）
     *
     * @param int $lunarYear 农历年
     * @param int $lunarMonth 农历月（闰月为负）
     * @param int $dayCount 天数
     * @param float $firstJulianDay 初一儒略日
     * @param int $index 年内月序（从 1 起计）
     */
    public function __construct(int $lunarYear, int $lunarMonth, int $dayCount, float $firstJulianDay, int $index)
    {
        $this->year = $lunarYear;
        $this->month = $lunarMonth;
        $this->dayCount = $dayCount;
        $this->firstJulianDay = $firstJulianDay;
        $this->index = $index;
        $this->zhiIndex = ($index - 1 + LunarUtil::$base_month_zhi_index) % 12;
    }

    /**
     * 通过农历年月获取农历月对象
     *
     * @param int $lunarYear 农历年
     * @param int $lunarMonth 农历月（1–12，闰月为负数）
     * @return LunarMonth|null 不存在时返回 null
     */
    public static function fromYm(int $lunarYear, int $lunarMonth): ?self
    {
        return LunarYear::fromYear($lunarYear)->getMonth($lunarMonth);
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
     * 获取农历月（闰月为负数）
     *
     * @return int 农历月
     */
    public function getMonth(): int
    {
        return $this->month;
    }

    /**
     * 获取天数
     *
     * @return int 天数（29 或 30）
     */
    public function getDayCount(): int
    {
        return $this->dayCount;
    }

    /**
     * 获取初一的儒略日
     *
     * @return float 儒略日
     */
    public function getFirstJulianDay(): float
    {
        return $this->firstJulianDay;
    }

    /**
     * 获取年内月序（从正月起计）
     *
     * @return int 月序（1 为正月）
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 获取月地支下标
     *
     * @return int 地支下标（0–11）
     */
    public function getZhiIndex(): int
    {
        return $this->zhiIndex;
    }

    /**
     * 获取月天干下标
     *
     * @return int 天干下标（0–9）
     */
    public function getGanIndex(): int
    {
        $offset = (LunarYear::fromYear($this->year)->getGanIndex() + 1) % 5 * 2;
        return ($this->index - 1 + $offset) % 10;
    }

    /**
     * 获取月天干
     *
     * @return string 天干，如甲
     */
    public function getGan(): string
    {
        return LunarUtil::$gan[$this->getGanIndex() + 1];
    }

    /**
     * 获取月地支
     *
     * @return string 地支，如寅
     */
    public function getZhi(): string
    {
        return LunarUtil::$zhi[$this->getZhiIndex() + 1];
    }

    /**
     * 获取月干支（月柱）
     *
     * @return string 干支，如甲寅
     */
    public function getGanZhi(): string
    {
        return $this->getGan() . $this->getZhi();
    }

    /**
     * 获取喜神方位
     *
     * @return string 喜神方位，如艮
     */
    public function getPositionXi(): string
    {
        return LunarUtil::$position_xi[$this->getGanIndex() + 1];
    }

    /**
     * 获取喜神方位描述
     *
     * @return string 喜神方位描述，如东北
     */
    public function getPositionXiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionXi()];
    }

    /**
     * 获取阳贵神方位
     *
     * @return string 阳贵神方位，如艮
     */
    public function getPositionYangGui(): string
    {
        return LunarUtil::$position_yang_gui[$this->getGanIndex() + 1];
    }

    /**
     * 获取阳贵神方位描述
     *
     * @return string 阳贵神方位描述，如东北
     */
    public function getPositionYangGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionYangGui()];
    }

    /**
     * 获取阴贵神方位
     *
     * @return string 阴贵神方位，如艮
     */
    public function getPositionYinGui(): string
    {
        return LunarUtil::$position_yin_gui[$this->getGanIndex() + 1];
    }

    /**
     * 获取阴贵神方位描述
     *
     * @return string 阴贵神方位描述，如东北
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
        return $fu[$this->getGanIndex() + 1];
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
        return $fu[$this->getGanIndex() + 1];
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
     * @return string 财神方位，如艮
     */
    public function getPositionCai(): string
    {
        return LunarUtil::$position_cai[$this->getGanIndex() + 1];
    }

    /**
     * 获取财神方位描述
     *
     * @return string 财神方位描述，如东北
     */
    public function getPositionCaiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionCai()];
    }

    /**
     * 是否闰月
     *
     * @return bool 闰月返回 true
     */
    public function isLeap(): bool
    {
        return $this->month < 0;
    }

    /**
     * 获取月太岁方位
     *
     * @return string 方位，如艮
     */
    public function getPositionTaiSui(): string
    {
        $m = abs($this->month);
        return match ($m) {
            1, 5, 9 => '艮',
            3, 7, 11 => '坤',
            4, 8, 12 => '巽',
            default => LunarUtil::$position_gan[Solar::fromJulianDay($this->getFirstJulianDay())->getLunar()->getMonthGanIndex()],
        };
    }

    /**
     * 获取月太岁方位描述
     *
     * @return string 方位描述，如东北
     */
    public function getPositionTaiSuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionTaiSui()];
    }

    /**
     * 获取值月九星（月紫白星歌诀：子午卯酉八白起，寅申巳亥二黑求，辰戌丑未五黄中。）
     *
     * @return NineStar 值月九星
     */
    public function getNineStar(): NineStar
    {
        $index = LunarYear::fromYear($this->year)->getZhiIndex() % 3;
        $m = abs($this->month);
        $monthZhiIndex = (13 + $m) % 12;
        $n = 27 - ($index * 3);
        if ($monthZhiIndex < LunarUtil::$base_month_zhi_index) {
            $n -= 3;
        }
        $offset = ($n - $monthZhiIndex) % 9;
        return NineStar::fromIndex($offset);
    }

    /**
     * 获取往后推 n 个月的农历月（往前推则 n 为负数）
     *
     * @param int $n 月数偏移
     * @return LunarMonth|null 目标农历月，不存在时返回 null
     */
    public function next(int $n): ?self
    {
        if (0 == $n) {
            return LunarMonth::fromYm($this->year, $this->month);
        }
        $rest = abs($n);
        $ny = $this->year;
        $iy = $ny;
        $im = $this->month;
        $index = 0;
        $months = LunarYear::fromYear($ny)->getMonths();
        if ($n > 0) {
            while (true) {
                $size = count($months);
                for ($i = 0; $i < $size; $i++) {
                    $m = $months[$i];
                    if ($m->getYear() == $iy && $m->getMonth() == $im) {
                        $index = $i;
                        break;
                    }
                }
                $more = $size - $index - 1;
                if ($rest < $more) {
                    break;
                }
                $rest -= $more;
                $lastMonth = $months[$size - 1];
                $iy = $lastMonth->getYear();
                $im = $lastMonth->getMonth();
                $ny++;
                $months = LunarYear::fromYear($ny)->getMonths();
            }
            return $months[$index + $rest];
        }
        while (true) {
            $size = count($months);
            for ($i = 0; $i < $size; $i++) {
                $m = $months[$i];
                if ($m->getYear() == $iy && $m->getMonth() == $im) {
                    $index = $i;
                    break;
                }
            }
            if ($rest <= $index) {
                break;
            }
            $rest -= $index;
            $firstMonth = $months[0];
            $iy = $firstMonth->getYear();
            $im = $firstMonth->getMonth();
            $ny--;
            $months = LunarYear::fromYear($ny)->getMonths();
        }
        return $months[$index - $rest];
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 如 2023.1
     */
    public function toString(): string
    {
        return $this->year . '.' . $this->month;
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 如 2023年闰二月(29天)
     */
    public function toFullString(): string
    {
        return $this->year . '年' . ($this->isLeap() ? '闰' : '') . abs($this->month) . '月(' . $this->dayCount . '天)';
    }

    /**
     * 魔术方法：转为字符串
     *
     * @return string 简短字符串
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
