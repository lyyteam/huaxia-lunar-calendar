<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\TaoUtil;
use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 道历
 *
 * 以黄帝纪元（公元前 2697 年）为起点的道教历法表示。
 */
class Tao
{
    /**
     * 道历起始公历年的偏移（黄帝纪元）
     *
     * @var int
     */
    public static int $birth_year = -2697;

    /**
     * 对应农历对象
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 构造道历对象
     *
     * @param Lunar $lunar 农历对象
     */
    public function __construct(Lunar $lunar)
    {
        $this->lunar = $lunar;
    }

    /**
     * 从农历对象创建道历
     *
     * @param Lunar $lunar 农历
     * @return self
     */
    public static function fromLunar(Lunar $lunar): self
    {
        return new Tao($lunar);
    }

    /**
     * 从道历年月日时分秒创建
     *
     * @param int|float|string $year 道历年
     * @param int|float|string $month 农历月
     * @param int|float|string $day 农历日
     * @param int|float|string $hour 时
     * @param int|float|string $minute 分
     * @param int|float|string $second 秒
     * @return self
     */
    public static function fromYmdHms(int|float|string $year, int|float|string $month, int|float|string $day, int|float|string $hour, int|float|string $minute, int|float|string $second): self
    {
        return Tao::fromLunar(Lunar::fromYmdHms($year + Tao::$birth_year, $month, $day, $hour, $minute, $second));
    }

    /**
     * 从道历年月日创建（时分秒为 0）
     *
     * @param int|float|string $year 道历年
     * @param int|float|string $month 农历月
     * @param int|float|string $day 农历日
     * @return self
     */
    public static function fromYmd(int|float|string $year, int|float|string $month, int|float|string $day): self
    {
        return Tao::fromYmdHms($year, $month, $day, 0, 0, 0);
    }

    /**
     * 获取农历对象
     *
     * @return Lunar 农历
     */
    public function getLunar(): Lunar
    {
        return $this->lunar;
    }

    /**
     * 获取道历年
     *
     * @return int 道历年
     */
    public function getYear(): int
    {
        return $this->lunar->getYear() - Tao::$birth_year;
    }

    /**
     * 获取农历月
     *
     * @return int 月（闰月为负）
     */
    public function getMonth(): int
    {
        return $this->lunar->getMonth();
    }

    /**
     * 获取农历日
     *
     * @return int 日
     */
    public function getDay(): int
    {
        return $this->lunar->getDay();
    }

    /**
     * 获取道历年的中文表示
     *
     * @return string 如「四千七百」
     */
    public function getYearInChinese(): string
    {
        $y = $this->getYear() . '';
        $s = '';
        for ($i = 0, $j = strlen($y); $i < $j; $i++) {
            $s .= LunarUtil::$number[ord(substr($y, $i, 1)) - 48];
        }
        return $s;
    }

    /**
     * 获取农历月的中文表示
     *
     * @return string 如「正」
     */
    public function getMonthInChinese(): string
    {
        return $this->lunar->getMonthInChinese();
    }

    /**
     * 获取农历日的中文表示
     *
     * @return string 如「初一」
     */
    public function getDayInChinese(): string
    {
        return $this->lunar->getDayInChinese();
    }

    /**
     * 获取道历节日列表
     *
     * @return TaoFestival[] 节日
     */
    public function getFestivals(): array
    {
        $l = TaoUtil::getFestivals($this->getMonth() . '-' . $this->getDay());
        $jq = $this->lunar->getJieQi();
        if (strcmp('冬至', $jq) === 0) {
            $l[] = new TaoFestival('元始天尊圣诞');
        } else if (strcmp('夏至', $jq) === 0) {
            $l[] = new TaoFestival('灵宝天尊圣诞');
        }
        if (!empty(TaoUtil::$ba_jie[$jq])) {
            $l[] = new TaoFestival(TaoUtil::$ba_jie[$jq]);
        }
        $gz = $this->lunar->getDayInGanZhi();
        if (!empty(TaoUtil::$ba_hui[$gz])) {
            $l[] = new TaoFestival(TaoUtil::$ba_hui[$gz]);
        }
        return $l;
    }

    /**
     * 判断当前月日是否在指定列表中
     *
     * @param list<string> $days 月-日列表
     * @return bool 匹配为 true
     */
    private function isDayIn(array $days): bool
    {
        $md = $this->getMonth() . '-' . $this->getDay();
        foreach ($days as $d) {
            if (strcmp($md, $d) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * 是否三会日
     *
     * @return bool
     */
    public function isDaySanHui(): bool
    {
        return $this->isDayIn(TaoUtil::$san_hui);
    }

    /**
     * 是否三元日
     *
     * @return bool
     */
    public function isDaySanYuan(): bool
    {
        return $this->isDayIn(TaoUtil::$san_yuan);
    }

    /**
     * 是否五腊日
     *
     * @return bool
     */
    public function isDayWuLa(): bool
    {
        return $this->isDayIn(TaoUtil::$wu_la);
    }

    /**
     * 是否八节日
     *
     * @return bool
     */
    public function isDayBaJie(): bool
    {
        return !empty(TaoUtil::$ba_jie[$this->lunar->getJieQi()]);
    }

    /**
     * 是否八会日
     *
     * @return bool
     */
    public function isDayBaHui(): bool
    {
        return !empty(TaoUtil::$ba_hui[$this->lunar->getDayInGanZhi()]);
    }

    /**
     * 是否明戊日（日干为戊）
     *
     * @return bool
     */
    public function isDayMingWu(): bool
    {
        return strcmp('戊', $this->lunar->getDayGan()) == 0;
    }

    /**
     * 是否暗戊日
     *
     * @return bool
     */
    public function isDayAnWu(): bool
    {
        return strcmp($this->lunar->getDayZhi(), TaoUtil::$an_wu[abs($this->getMonth()) - 1]) === 0;
    }

    /**
     * 是否戊日（明戊或暗戊）
     *
     * @return bool
     */
    public function isDayWu(): bool
    {
        return $this->isDayMingWu() || $this->isDayAnWu();
    }

    /**
     * 是否天赦日
     *
     * @return bool
     */
    public function isDayTianShe(): bool
    {
        $mz = $this->lunar->getMonthZhi();
        $dgz = $this->lunar->getDayInGanZhi();
        if (strpos('寅卯辰', $mz) !== false) {
            return '戊寅' === $dgz;
        }
        if (strpos('巳午未', $mz) !== false) {
            return '甲午' === $dgz;
        }
        if (strpos('申酉戌', $mz) !== false) {
            return '戊申' === $dgz;
        }
        if (strpos('亥子丑', $mz) !== false) {
            return '甲子' === $dgz;
        }
        return false;
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 道历中文日期
     */
    public function toString(): string
    {
        return sprintf('%s年%s月%s', $this->getYearInChinese(), $this->getMonthInChinese(), $this->getDayInChinese());
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 含天运、干支的道历描述
     */
    public function toFullString(): string
    {
        return sprintf(
            '道歷%s年，天運%s年，%s月，%s日。%s月%s日，%s時。',
            $this->getYearInChinese(),
            $this->lunar->getYearInGanZhi(),
            $this->lunar->getMonthInGanZhi(),
            $this->lunar->getDayInGanZhi(),
            $this->getMonthInChinese(),
            $this->getDayInChinese(),
            $this->lunar->getTimeZhi()
        );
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
