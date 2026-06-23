<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\FotoUtil;
use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 佛历
 *
 * 基于农历换算佛历纪年，并提供斋日、因果犯忌、纪念日、二十八宿等佛历民俗信息。
 */
class Foto
{
    /**
     * 佛历与公历纪年差（佛历年 = 公历年 − dead_year，春节后 +1）
     *
     * @var int
     */
    public static int $dead_year = -543;

    /**
     * 对应的农历对象
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 构造佛历对象
     *
     * @param Lunar $lunar 农历对象
     */
    public function __construct(Lunar $lunar)
    {
        $this->lunar = $lunar;
    }

    /**
     * 由农历对象创建佛历实例
     *
     * @param Lunar $lunar 农历对象
     * @return self
     */
    public static function fromLunar(Lunar $lunar): self
    {
        return new self($lunar);
    }

    /**
     * 由佛历年月日时分秒创建佛历对象
     *
     * 内部换算为对应公历时刻后构造农历，再包装为佛历。
     *
     * @param int|float|string $year 佛历年份
     * @param int|float|string $month 农历月份（闰月为负）
     * @param int|float|string $day 农历日
     * @param int|float|string $hour 对应公历小时
     * @param int|float|string $minute 对应公历分钟
     * @param int|float|string $second 对应公历秒
     * @return self
     */
    public static function fromYmdHms(
        int|float|string $year,
        int|float|string $month,
        int|float|string $day,
        int|float|string $hour,
        int|float|string $minute,
        int|float|string $second
    ): self {
        return self::fromLunar(Lunar::fromYmdHms(
            $year + self::$dead_year - 1,
            $month,
            $day,
            $hour,
            $minute,
            $second
        ));
    }

    /**
     * 由佛历年月日创建佛历对象（时分秒为 0）
     *
     * @param int|float|string $year 佛历年份
     * @param int|float|string $month 农历月份（闰月为负）
     * @param int|float|string $day 农历日
     * @return self
     */
    public static function fromYmd(int|float|string $year, int|float|string $month, int|float|string $day): self
    {
        return self::fromYmdHms($year, $month, $day, 0, 0, 0);
    }

    /**
     * 获取对应农历对象
     *
     * @return Lunar
     */
    public function getLunar(): Lunar
    {
        return $this->lunar;
    }

    /**
     * 获取佛历年份
     *
     * 以公历年为基准换算；若公历年与农历年春节同年则佛历年 +1。
     *
     * @return int 佛历年份
     */
    public function getYear(): int
    {
        $sy = $this->lunar->getSolar()->getYear();
        $y = $sy - self::$dead_year;
        if ($sy === $this->lunar->getYear()) {
            $y++;
        }

        return $y;
    }

    /**
     * 获取农历月份（闰月为负）
     *
     * @return int
     */
    public function getMonth(): int
    {
        return $this->lunar->getMonth();
    }

    /**
     * 获取农历日
     *
     * @return int
     */
    public function getDay(): int
    {
        return $this->lunar->getDay();
    }

    /**
     * 获取佛历年份的中文数字表示
     *
     * @return string 如「二五六八」
     */
    public function getYearInChinese(): string
    {
        $y = (string) $this->getYear();
        $s = '';
        for ($i = 0, $j = strlen($y); $i < $j; $i++) {
            $s .= LunarUtil::$number[ord(substr($y, $i, 1)) - 48];
        }

        return $s;
    }

    /**
     * 获取农历月份中文表示（含闰月标记）
     *
     * @return string
     */
    public function getMonthInChinese(): string
    {
        return $this->lunar->getMonthInChinese();
    }

    /**
     * 获取农历日中文表示
     *
     * @return string
     */
    public function getDayInChinese(): string
    {
        return $this->lunar->getDayInChinese();
    }

    /**
     * 获取当日因果犯忌列表
     *
     * @return list<FotoFestival> 因果犯忌对象列表
     */
    public function getFestivals(): array
    {
        return FotoUtil::getFestivals(abs($this->getMonth()) . '-' . $this->getDay());
    }

    /**
     * 获取当日佛历纪念日名称列表
     *
     * @return list<string> 纪念日名称
     */
    public function getOtherFestivals(): array
    {
        $l = [];
        $key = $this->getMonth() . '-' . $this->getDay();
        if (!empty(FotoUtil::$other_festival[$key])) {
            foreach (FotoUtil::$other_festival[$key] as $f) {
                $l[] = $f;
            }
        }

        return $l;
    }

    /**
     * 是否为月斋（正月、五月、九月）
     *
     * @return bool
     */
    public function isMonthZhai(): bool
    {
        $m = $this->getMonth();

        return $m === 1 || $m === 5 || $m === 9;
    }

    /**
     * 是否为杨公忌日
     *
     * @return bool
     */
    public function isDayYangGong(): bool
    {
        foreach ($this->getFestivals() as $f) {
            if ($f->getName() === '杨公忌') {
                return true;
            }
        }

        return false;
    }

    /**
     * 是否为朔望斋（初一、十五）
     *
     * @return bool
     */
    public function isDayZhaiShuoWang(): bool
    {
        $d = $this->getDay();

        return $d === 1 || $d === 15;
    }

    /**
     * 是否为六斋日（初八、十四、十五、二十三、二十九、三十；小月二十八日亦算）
     *
     * @return bool
     */
    public function isDayZhaiSix(): bool
    {
        $d = $this->getDay();
        if ($d === 8 || $d === 14 || $d === 15 || $d === 23 || $d === 29 || $d === 30) {
            return true;
        }
        if ($d === 28) {
            $m = LunarMonth::fromYm($this->lunar->getYear(), $this->getMonth());

            return $m !== null && $m->getDayCount() !== 30;
        }

        return false;
    }

    /**
     * 是否为十斋日
     *
     * @return bool
     */
    public function isDayZhaiTen(): bool
    {
        $d = $this->getDay();

        return $d === 1 || $d === 8 || $d === 14 || $d === 15 || $d === 18
            || $d === 23 || $d === 24 || $d === 28 || $d === 29 || $d === 30;
    }

    /**
     * 是否为观音斋日
     *
     * @return bool
     */
    public function isDayZhaiGuanYin(): bool
    {
        $k = $this->getMonth() . '-' . $this->getDay();
        foreach (FotoUtil::$day_zhai_guan_yin as $d) {
            if ($k === $d) {
                return true;
            }
        }

        return false;
    }

    /**
     * 获取当日二十八宿
     *
     * @return string 宿名
     */
    public function getXiu(): string
    {
        return FotoUtil::getXiu($this->getMonth(), $this->getDay());
    }

    /**
     * 获取当日宿吉凶
     *
     * @return string 「吉」或「凶」
     */
    public function getXiuLuck(): string
    {
        return LunarUtil::$xiu_luck[$this->getXiu()];
    }

    /**
     * 获取当日宿歌诀
     *
     * @return string
     */
    public function getXiuSong(): string
    {
        return LunarUtil::$xiu_song[$this->getXiu()];
    }

    /**
     * 获取当日宿政（人伦分类）
     *
     * @return string
     */
    public function getZheng(): string
    {
        return LunarUtil::$zheng[$this->getXiu()];
    }

    /**
     * 获取当日宿对应动物
     *
     * @return string
     */
    public function getAnimal(): string
    {
        return LunarUtil::$animal[$this->getXiu()];
    }

    /**
     * 获取当日宿所属七政宫
     *
     * @return string
     */
    public function getGong(): string
    {
        return LunarUtil::$gong[$this->getXiu()];
    }

    /**
     * 获取当日七政宫对应神兽
     *
     * @return string
     */
    public function getShou(): string
    {
        return LunarUtil::$shou[$this->getGong()];
    }

    /**
     * 佛历日期中文简写
     *
     * @return string 如「二五六八年正月初一」
     */
    public function toString(): string
    {
        return sprintf('%s年%s月%s', $this->getYearInChinese(), $this->getMonthInChinese(), $this->getDayInChinese());
    }

    /**
     * 魔术方法，同 {@see toString()}
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * 佛历日期中文全称（含因果犯忌）
     *
     * @return string
     */
    public function toFullString(): string
    {
        $s = $this->toString();
        foreach ($this->getFestivals() as $f) {
            $s .= ' (' . $f . ')';
        }

        return $s;
    }
}
