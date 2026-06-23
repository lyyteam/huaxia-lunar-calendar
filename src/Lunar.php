<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;
use Lyyteam\HuaxiaLunar\Util\SolarUtil;
use DateTime;

/**
 * 农历日期
 *
 * 表示中国传统阴历（农历）的年月日时分秒，并与对应公历时刻绑定。
 * 提供干支、节气、节日、宜忌、八字等派生信息的计算与查询。
 */
class Lunar
{
    /**
     * 节气表，国标以冬至为首个节气
     *
     * @var list<string>
     */
    public static array $JIE_QI = [
        '冬至', '小寒', '大寒', '立春',
        '雨水', '惊蛰', '春分', '清明',
        '谷雨', '立夏', '小满', '芒种',
        '夏至', '小暑', '大暑', '立秋',
        '处暑', '白露', '秋分', '寒露',
        '霜降', '立冬', '小雪', '大雪'
    ];

    /**
     * 实际的节气表
     *
     * @var list<string>
     */
    public static array $JIE_QI_IN_USE = [
        'DA_XUE', '冬至', '小寒', '大寒',
        '立春', '雨水', '惊蛰', '春分',
        '清明', '谷雨', '立夏', '小满',
        '芒种', '夏至', '小暑', '大暑',
        '立秋', '处暑', '白露', '秋分',
        '寒露', '霜降', '立冬', '小雪',
        '大雪', 'DONG_ZHI', 'XIAO_HAN', 'DA_HAN',
        'LI_CHUN', 'YU_SHUI', 'JING_ZHE'
    ];

    /**
     * 年
     * @var int
     */
    private int $year;

    /**
     * 月（闰月为负数，如闰三月为 -3）
     *
     * @var int
     */
    private int $month;

    /**
     * 日
     * @var int
     */
    private int $day;

    /**
     * 时
     * @var int
     */
    private int $hour;

    /**
     * 分
     * @var int
     */
    private int $minute;

    /**
     * 秒
     * @var int
     */
    private int $second;

    /**
     * 对应公历
     * @var Solar
     */
    private Solar $solar;

    /**
     * 时对应的天干下标，0-9
     * @var int
     */
    private int $timeGanIndex;

    /**
     * 时对应的天干下标（八字流派2，晚子时日柱算当天），0-9
     *
     * @var int
     */
    private int $timeGanIndexExact2;

    /**
     * 时对应的地支下标，0-11
     * @var int
     */
    private int $timeZhiIndex;

    /**
     * 日对应的天干下标，0-9
     * @var int
     */
    private int $dayGanIndex;

    /**
     * 日对应的天干下标（八字流派1，晚子时日柱算明天），0-9
     * @var int
     */
    private int $dayGanIndexExact;

    /**
     * 日对应的天干下标（八字流派2，晚子时日柱算当天），0-9
     * @var int
     */
    private int $dayGanIndexExact2;

    /**
     * 日对应的地支下标，0-11
     * @var int
     */
    private int $dayZhiIndex;

    /**
     * 日对应的地支下标（八字流派1，晚子时日柱算明天），0-11
     *
     * @var int
     */
    private int $dayZhiIndexExact;

    /**
     * 日对应的地支下标（八字流派2，晚子时日柱算当天），0-11
     *
     * @var int
     */
    private int $dayZhiIndexExact2;

    /**
     * 月对应的天干下标（以节交接当天起算），0-9
     * @var int
     */
    private int $monthGanIndex;

    /**
     * 月对应的地支下标（以节交接当天起算），0-11
     * @var int
     */
    private int $monthZhiIndex;

    /**
     * 月对应的天干下标（最精确的，供八字用，以节交接时刻起算），0-9
     * @var int
     */
    private int $monthGanIndexExact;

    /**
     * 月对应的地支下标（最精确的，供八字用，以节交接时刻起算），0-11
     * @var int
     */
    private int $monthZhiIndexExact;

    /**
     * 年对应的天干下标（国标，以正月初一为起点），0-9
     * @var int
     */
    private int $yearGanIndex;

    /**
     * 年对应的地支下标（国标，以正月初一为起点），0-11
     * @var int
     */
    private int $yearZhiIndex;

    /**
     * 年对应的天干下标（月干计算用，以立春为起点），0-9
     * @var int
     */
    private int $yearGanIndexByLiChun;

    /**
     * 年对应的地支下标（月支计算用，以立春为起点），0-11
     * @var int
     */
    private int $yearZhiIndexByLiChun;

    /**
     * 年对应的天干下标（最精确的，供八字用，以立春交接时刻为起点），0-9
     * @var int
     */
    private int $yearGanIndexExact;

    /**
     * 年对应的地支下标（最精确的，供八字用，以立春交接时刻为起点），0-11
     * @var int
     */
    private int $yearZhiIndexExact;

    /**
     * 周下标，0-6
     * @var int
     */
    private int $weekIndex;

    /**
     * 24节气表（对应公历的准确时刻）
     *
     * @var array<string, Solar>
     */
    private array $jieQi = [];

    /**
     * 八字
     *
     * @var EightChar|null
     */
    private ?EightChar $eightChar = null;

    /**
     * 构造农历日期（内部使用，请通过静态工厂方法创建）
     *
     * @param int $lunarYear 农历年
     * @param int $lunarMonth 农历月（闰月为负）
     * @param int $lunarDay 农历日
     * @param int $hour 时（0–23）
     * @param int $minute 分（0–59）
     * @param int $second 秒（0–59）
     * @param Solar $solar 对应公历时刻
     * @param LunarYear $y 农历年对象（用于计算节气等）
     */
    private function __construct(int $lunarYear, int $lunarMonth, int $lunarDay, int $hour, int $minute, int $second, Solar $solar, LunarYear $y)
    {
        $this->year = $lunarYear;
        $this->month = $lunarMonth;
        $this->day = $lunarDay;
        $this->hour = $hour;
        $this->minute = $minute;
        $this->second = $second;
        $this->solar = $solar;
        $this->compute($y);
    }

    /**
     * 通过指定农历年月日获取农历
     * @param int $lunarYear 年（农历）
     * @param int $lunarMonth 月（农历），1到12，闰月为负，即闰2月=-2
     * @param int $lunarDay 日（农历），1到30
     * @return Lunar
     */
    public static function fromYmd(int $lunarYear, int $lunarMonth, int $lunarDay): self
    {
        return self::fromYmdHms($lunarYear, $lunarMonth, $lunarDay, 0, 0, 0);
    }

    /**
     * 通过指定农历年月日时分秒获取农历
     * @param int $lunarYear 年（农历）
     * @param int $lunarMonth 月（农历），1到12，闰月为负，即闰2月=-2
     * @param int $lunarDay 日（农历），1到30
     * @param int $hour 小时（公历）
     * @param int $minute 分钟（公历）
     * @param int $second 秒钟（公历）
     * @return Lunar
     */
    public static function fromYmdHms(int $lunarYear, int $lunarMonth, int $lunarDay, int $hour, int $minute, int $second): self
    {
        $y = LunarYear::fromYear($lunarYear);
        $m = $y->getMonth($lunarMonth);
        $noon = Solar::fromJulianDay($m->getFirstJulianDay() + $lunarDay - 1);
        $solar = Solar::fromYmdHms($noon->getYear(), $noon->getMonth(), $noon->getDay(), $hour, $minute, $second);
        if ($noon->getYear() != $lunarYear) {
            $y = LunarYear::fromYear($noon->getYear());
        }
        return new Lunar($lunarYear, $lunarMonth, $lunarDay, $hour, $minute, $second, $solar, $y);
    }

    /**
     * 通过DateTime初始化
     * @param DateTime $date DateTime
     * @return Lunar
     */
    public static function fromDate(DateTime $date): self
    {
        return self::fromSolar(Solar::fromDate($date));
    }

    /**
     * 通过公历初始化
     * @param Solar $solar 公历
     * @return Lunar
     */
    public static function fromSolar(Solar $solar): self
    {
        $ly = LunarYear::fromYear($solar->getYear());
        $lunarYear = 0;
        $lunarMonth = 0;
        $lunarDay = 0;
        foreach ($ly->getMonths() as $m) {
            $days = $solar->subtract(Solar::fromJulianDay($m->getFirstJulianDay()));
            if ($days < $m->getDayCount()) {
                $lunarYear = $m->getYear();
                $lunarMonth = $m->getMonth();
                $lunarDay = $days + 1;
                break;
            }
        }
        return new Lunar($lunarYear, $lunarMonth, $lunarDay, $solar->getHour(), $solar->getMinute(), $solar->getSecond(), $solar, $ly);
    }

    /**
     * 计算节气表
     * @param LunarYear $y
     */
    private function computeJieQi(LunarYear $y): void
    {
        $jds = $y->getJieQiJulianDays();
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE); $i < $j; $i++) {
            $this->jieQi[self::$JIE_QI_IN_USE[$i]] = Solar::fromJulianDay($jds[$i]);
        }
    }

    /**
     * 计算干支纪年
     */
    private function computeYear(): void
    {
        //以正月初一开始
        $offset = $this->year - 4;
        $yearGanIndex = $offset % 10;
        $yearZhiIndex = $offset % 12;

        if ($yearGanIndex < 0) {
            $yearGanIndex += 10;
        }

        if ($yearZhiIndex < 0) {
            $yearZhiIndex += 12;
        }

        //以立春作为新一年的开始的干支纪年
        $g = $yearGanIndex;
        $z = $yearZhiIndex;

        //精确的干支纪年，以立春交接时刻为准
        $gExact = $yearGanIndex;
        $zExact = $yearZhiIndex;

        $solarYear = $this->solar->getYear();
        $solarYmd = $this->solar->toYmd();
        $solarYmdHms = $this->solar->toYmdHms();

        //获取立春的公历时刻
        $liChun = $this->jieQi['立春'];
        if ($liChun->getYear() != $solarYear) {
            $liChun = $this->jieQi['LI_CHUN'];
        }
        $liChunYmd = $liChun->toYmd();
        $liChunYmdHms = $liChun->toYmdHms();

        //公历和农历年份相同代表正月初一及以后
        if ($this->year === $solarYear) {
            //立春日期判断
            if (strcmp($solarYmd, $liChunYmd) < 0) {
                $g--;
                $z--;
            }
            //立春交接时刻判断
            if (strcmp($solarYmdHms, $liChunYmdHms) < 0) {
                $gExact--;
                $zExact--;
            }
        } else if ($this->year < $solarYear) {
            if (strcmp($solarYmd, $liChunYmd) >= 0) {
                $g++;
                $z++;
            }
            if (strcmp($solarYmdHms, $liChunYmdHms) >= 0) {
                $gExact++;
                $zExact++;
            }
        }

        $this->yearGanIndex = $yearGanIndex;
        $this->yearZhiIndex = $yearZhiIndex;

        $this->yearGanIndexByLiChun = ($g < 0 ? $g + 10 : $g) % 10;
        $this->yearZhiIndexByLiChun = ($z < 0 ? $z + 12 : $z) % 12;

        $this->yearGanIndexExact = ($gExact < 0 ? $gExact + 10 : $gExact) % 10;
        $this->yearZhiIndexExact = ($zExact < 0 ? $zExact + 12 : $zExact) % 12;
    }

    /**
     * 干支纪月计算
     */
    private function computeMonth(): void
    {
        $start = null;
        $ymd = $this->solar->toYmd();
        $time = $this->solar->toYmdHms();
        $size = count(self::$JIE_QI_IN_USE);

        //序号：大雪以前-3，大雪到小寒之间-2，小寒到立春之间-1，立春之后0
        $index = -3;
        for ($i = 0; $i < $size; $i += 2) {
            $end = $this->jieQi[self::$JIE_QI_IN_USE[$i]];
            $symd = (null == $start) ? $ymd : $start->toYmd();
            if (strcmp($ymd, $symd) >= 0 && strcmp($ymd, $end->toYmd()) < 0) {
                break;
            }
            $start = $end;
            $index++;
        }
        //干偏移值（以立春当天起算）
        $offset = ((($this->yearGanIndexByLiChun + ($index < 0 ? 1 : 0)) % 5 + 1) * 2) % 10;
        $this->monthGanIndex = (($index < 0 ? $index + 10 : $index) + $offset) % 10;
        $this->monthZhiIndex = (($index < 0 ? $index + 12 : $index) + LunarUtil::$base_month_zhi_index) % 12;

        $start = null;
        $index = -3;
        for ($i = 0; $i < $size; $i += 2) {
            $end = $this->jieQi[self::$JIE_QI_IN_USE[$i]];
            $stime = null == $start ? $time : $start->toYmdHms();
            if (strcmp($time, $stime) >= 0 && strcmp($time, $end->toYmdHms()) < 0) {
                break;
            }
            $start = $end;
            $index++;
        }
        //干偏移值（以立春交接时刻起算）
        $offset = ((($this->yearGanIndexExact + ($index < 0 ? 1 : 0)) % 5 + 1) * 2) % 10;
        $this->monthGanIndexExact = (($index < 0 ? $index + 10 : $index) + $offset) % 10;
        $this->monthZhiIndexExact = (($index < 0 ? $index + 12 : $index) + LunarUtil::$base_month_zhi_index) % 12;
    }

    /**
     * 干支纪日计算
     */
    private function computeDay(): void
    {
        $noon = Solar::fromYmdHms($this->solar->getYear(), $this->solar->getMonth(), $this->solar->getDay(), 12, 0, 0);
        $offset = (int)$noon->getJulianDay() - 11;
        $dayGanIndex = $offset % 10;
        $dayZhiIndex = $offset % 12;

        $this->dayGanIndex = $dayGanIndex;
        $this->dayZhiIndex = $dayZhiIndex;

        $dayGanExact = $dayGanIndex;
        $dayZhiExact = $dayZhiIndex;

        $this->dayGanIndexExact2 = $dayGanExact;
        $this->dayZhiIndexExact2 = $dayZhiExact;

        $hm = ($this->hour < 10 ? '0' : '') . $this->hour . ':' . ($this->minute < 10 ? '0' : '') . $this->minute;
        if (strcmp($hm, '23:00') >= 0 && strcmp($hm, '23:59') <= 0) {
            $dayGanExact++;
            if ($dayGanExact >= 10) {
                $dayGanExact -= 10;
            }
            $dayZhiExact++;
            if ($dayZhiExact >= 12) {
                $dayZhiExact -= 12;
            }
        }

        $this->dayGanIndexExact = $dayGanExact;
        $this->dayZhiIndexExact = $dayZhiExact;
    }

    /**
     * 干支纪时计算
     */
    private function computeTime(): void
    {
        $this->timeZhiIndex = LunarUtil::getTimeZhiIndex(($this->hour < 10 ? '0' : '') . $this->hour . ':' . ($this->minute < 10 ? '0' : '') . $this->minute);
        $this->timeGanIndex = ($this->dayGanIndexExact % 5 * 2 + $this->timeZhiIndex) % 10;
        $this->timeGanIndexExact2 = ($this->dayGanIndexExact2 % 5 * 2 + $this->timeZhiIndex) % 10;
    }

    /**
     * 星期计算
     */
    private function computeWeek(): void
    {
        $this->weekIndex = $this->solar->getWeek();
    }

    /**
     * 计算干支、节气、星期等派生字段
     *
     * @param LunarYear $y 农历年对象
     */
    private function compute(LunarYear $y): void
    {
        $this->computeJieQi($y);
        $this->computeYear();
        $this->computeMonth();
        $this->computeDay();
        $this->computeTime();
        $this->computeWeek();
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
     * 获取农历日
     *
     * @return int 农历日
     */
    public function getDay(): int
    {
        return $this->day;
    }

    /**
     * 获取时（0–23）
     *
     * @return int 时
     */
    public function getHour(): int
    {
        return $this->hour;
    }

    /**
     * 获取分（0–59）
     *
     * @return int 分
     */
    public function getMinute(): int
    {
        return $this->minute;
    }

    /**
     * 获取秒（0–59）
     *
     * @return int 秒
     */
    public function getSecond(): int
    {
        return $this->second;
    }

    /**
     * 获取对应公历时刻
     *
     * @return Solar 公历
     */
    public function getSolar(): Solar
    {
        return $this->solar;
    }

    /**
     * 获取年份的天干（以正月初一作为新年的开始）
     * @return string 天干，如辛
     */
    public function getYearGan(): string
    {
        return LunarUtil::$gan[$this->yearGanIndex + 1];
    }

    /**
     * 获取年份的天干（以立春当天作为新年的开始）
     *
     * @return string 天干，如辛
     */
    public function getYearGanByLiChun(): string
    {
        return LunarUtil::$gan[$this->yearGanIndexByLiChun + 1];
    }

    /**
     * 获取最精确的年份天干（以立春交接的时刻作为新年的开始）
     *
     * @return string 天干，如辛
     */
    public function getYearGanExact(): string
    {
        return LunarUtil::$gan[$this->yearGanIndexExact + 1];
    }

    /**
     * 获取年份的地支（以正月初一作为新年的开始）
     *
     * @return string 地支，如亥
     */
    public function getYearZhi(): string
    {
        return LunarUtil::$zhi[$this->yearZhiIndex + 1];
    }

    /**
     * 获取年份的地支（以立春当天作为新年的开始）
     *
     * @return string 地支，如亥
     */
    public function getYearZhiByLiChun(): string
    {
        return LunarUtil::$zhi[$this->yearZhiIndexByLiChun + 1];
    }

    /**
     * 获取最精确的年份地支（以立春交接的时刻作为新年的开始）
     *
     * @return string 地支，如亥
     */
    public function getYearZhiExact(): string
    {
        return LunarUtil::$zhi[$this->yearZhiIndexExact + 1];
    }

    /**
     * 获取干支纪年（年柱）（以正月初一作为新年的开始）
     * @return string 年份的干支（年柱），如辛亥
     */
    public function getYearInGanZhi(): string
    {
        return $this->getYearGan() . $this->getYearZhi();
    }

    /**
     * 获取干支纪年（年柱）（以立春当天作为新年的开始）
     * @return string 年份的干支（年柱），如辛亥
     */
    public function getYearInGanZhiByLiChun(): string
    {
        return $this->getYearGanByLiChun() . $this->getYearZhiByLiChun();
    }

    /**
     * 获取干支纪年（年柱）（以立春交接的时刻作为新年的开始）
     * @return string 年份的干支（年柱），如辛亥
     */
    public function getYearInGanZhiExact(): string
    {
        return $this->getYearGanExact() . $this->getYearZhiExact();
    }

    /**
     * 获取干支纪月（月柱）（以节交接当天起算）
     * <p>月天干口诀：甲己丙寅首，乙庚戊寅头。丙辛从庚寅，丁壬壬寅求，戊癸甲寅居，周而复始流。</p>
     * <p>月地支：正月起寅</p>
     *
     * @return string 干支纪月（月柱），如己卯
     */
    public function getMonthInGanZhi(): string
    {
        return $this->getMonthGan() . $this->getMonthZhi();
    }

    /**
     * 获取精确的干支纪月（月柱）（以节交接时刻起算）
     * <p>月天干口诀：甲己丙寅首，乙庚戊寅头。丙辛从庚寅，丁壬壬寅求，戊癸甲寅居，周而复始流。</p>
     * <p>月地支：正月起寅</p>
     *
     * @return string 干支纪月（月柱），如己卯
     */
    public function getMonthInGanZhiExact(): string
    {
        return $this->getMonthGanExact() . $this->getMonthZhiExact();
    }

    /**
     * 获取月天干（以节交接当天起算）
     * @return string 月天干，如己
     */
    public function getMonthGan(): string
    {
        return LunarUtil::$gan[$this->monthGanIndex + 1];
    }

    /**
     * 获取精确的月天干（以节交接时刻起算）
     * @return string 月天干，如己
     */
    public function getMonthGanExact(): string
    {
        return LunarUtil::$gan[$this->monthGanIndexExact + 1];
    }

    /**
     * 获取月地支（以节交接当天起算）
     * @return string 月地支，如卯
     */
    public function getMonthZhi(): string
    {
        return LunarUtil::$zhi[$this->monthZhiIndex + 1];
    }

    /**
     * 获取精确的月地支（以节交接时刻起算）
     * @return string 月地支，如卯
     */
    public function getMonthZhiExact(): string
    {
        return LunarUtil::$zhi[$this->monthZhiIndexExact + 1];
    }

    /**
     * 获取干支纪日（日柱）
     *
     * @return string 干支纪日（日柱），如己卯
     */
    public function getDayInGanZhi(): string
    {
        return $this->getDayGan() . $this->getDayZhi();
    }

    /**
     * 获取干支纪日（日柱，八字流派1，晚子时日柱算明天）
     * @return string 干支纪日（日柱），如己卯
     */
    public function getDayInGanZhiExact(): string
    {
        return $this->getDayGanExact() . $this->getDayZhiExact();
    }

    /**
     * 获取干支纪日（日柱，八字流派2，晚子时日柱算当天）
     * @return string 干支纪日（日柱），如己卯
     */
    public function getDayInGanZhiExact2(): string
    {
        return $this->getDayGanExact2() . $this->getDayZhiExact2();
    }

    /**
     * 获取日天干
     *
     * @return string 日天干，如甲
     */
    public function getDayGan(): string
    {
        return LunarUtil::$gan[$this->dayGanIndex + 1];
    }

    /**
     * 获取日天干（八字流派1，晚子时日柱算明天）
     * @return string 日天干，如甲
     */
    public function getDayGanExact(): string
    {
        return LunarUtil::$gan[$this->dayGanIndexExact + 1];
    }

    /**
     * 获取日天干（八字流派1，晚子时日柱算当天）
     * @return string 日天干，如甲
     */
    public function getDayGanExact2(): string
    {
        return LunarUtil::$gan[$this->dayGanIndexExact2 + 1];
    }

    /**
     * 获取日地支
     *
     * @return string 日地支，如卯
     */
    public function getDayZhi(): string
    {
        return LunarUtil::$zhi[$this->dayZhiIndex + 1];
    }

    /**
     * 获取日地支（八字流派1，晚子时日柱算明天）
     * @return string 日地支，如卯
     */
    public function getDayZhiExact(): string
    {
        return LunarUtil::$zhi[$this->dayZhiIndexExact + 1];
    }

    /**
     * 获取日地支（八字流派1，晚子时日柱算当天）
     * @return string 日地支，如卯
     */
    public function getDayZhiExact2(): string
    {
        return LunarUtil::$zhi[$this->dayZhiIndexExact2 + 1];
    }

    /**
     * 获取年生肖（以正月初一起算）
     *
     * @return string 年生肖，如虎
     */
    public function getYearShengXiao(): string
    {
        return LunarUtil::$sheng_xiao[$this->yearZhiIndex + 1];
    }

    /**
     * 获取年生肖（以立春当天起算）
     *
     * @return string 年生肖，如虎
     */
    public function getYearShengXiaoByLiChun(): string
    {
        return LunarUtil::$sheng_xiao[$this->yearZhiIndexByLiChun + 1];
    }

    /**
     * 获取精确的年生肖（以立春交接时刻起算）
     *
     * @return string 年生肖，如虎
     */
    public function getYearShengXiaoExact(): string
    {
        return LunarUtil::$sheng_xiao[$this->yearZhiIndexExact + 1];
    }

    /**
     * 获取月生肖
     *
     * @return string 月生肖，如虎
     */
    public function getMonthShengXiao(): string
    {
        return LunarUtil::$sheng_xiao[$this->monthZhiIndex + 1];
    }

    /**
     * 获取日生肖
     *
     * @return string 日生肖，如虎
     */
    public function getDayShengXiao(): string
    {
        return LunarUtil::$sheng_xiao[$this->dayZhiIndex + 1];
    }

    /**
     * 获取时辰生肖
     *
     * @return string 时辰生肖，如虎
     */
    public function getTimeShengXiao(): string
    {
        return LunarUtil::$sheng_xiao[$this->timeZhiIndex + 1];
    }

    /**
     * 获取中文的年
     *
     * @return string 中文年，如二零零一
     */
    public function getYearInChinese(): string
    {
        $y = $this->year . '';
        $s = '';
        for ($i = 0, $j = strlen($y); $i < $j; $i++) {
            $s .= LunarUtil::$number[ord(substr($y, $i, 1)) - 48];
        }
        return $s;
    }

    /**
     * 获取中文的月
     *
     * @return string 中文月，如正
     */
    public function getMonthInChinese(): string
    {
        return ($this->month < 0 ? '闰' : '') . LunarUtil::$month[abs($this->month)];
    }

    /**
     * 获取中文日
     *
     * @return string 中文日，如初一
     */
    public function getDayInChinese(): string
    {
        return LunarUtil::$day[$this->day];
    }

    /**
     * 获取时辰（地支）
     * @return string 时辰（地支）
     */
    public function getTimeZhi(): string
    {
        return LunarUtil::$zhi[$this->timeZhiIndex + 1];
    }

    /**
     * 获取时辰（天干）
     * @return string 时辰（天干）
     */
    public function getTimeGan(): string
    {
        return LunarUtil::$gan[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰干支（时柱）
     * @return string 时辰干支（时柱）
     */
    public function getTimeInGanZhi(): string
    {
        return $this->getTimeGan() . $this->getTimeZhi();
    }

    /**
     * 获取时辰天干（八字流派2，晚子时日柱算当天）
     *
     * @return string 时辰天干
     */
    public function getTimeGanExact2(): string
    {
        return LunarUtil::$gan[$this->timeGanIndexExact2 + 1];
    }

    /**
     * 获取时辰干支（八字流派2，晚子时日柱算当天）
     *
     * @return string 时辰干支（时柱）
     */
    public function getTimeInGanZhiExact2(): string
    {
        return $this->getTimeGanExact2() . $this->getTimeZhi();
    }

    /**
     * 获取季节
     * @return string 农历季节
     */
    public function getSeason(): string
    {
        return LunarUtil::$season[abs($this->month)];
    }

    /**
     * 将内部节气键名转换为中文名称
     *
     * @param string $name 节气键名
     * @return string 中文节气名
     */
    private function convertJieQi(string $name): string
    {
        $jq = $name;
        if (strcmp('DONG_ZHI', $jq) === 0) {
            $jq = '冬至';
        } else if (strcmp('DA_HAN', $jq) === 0) {
            $jq = '大寒';
        } else if (strcmp('XIAO_HAN', $jq) === 0) {
            $jq = '小寒';
        } else if (strcmp('LI_CHUN', $jq) === 0) {
            $jq = '立春';
        } else if (strcmp('DA_XUE', $jq) === 0) {
            $jq = '大雪';
        } else if (strcmp('YU_SHUI', $jq) === 0) {
            $jq = '雨水';
        } else if (strcmp('JING_ZHE', $jq) === 0) {
            $jq = '惊蛰';
        }
        return $jq;
    }

    /**
     * 获取节
     *
     * @return string 节
     */
    public function getJie(): string
    {
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE); $i < $j; $i += 2) {
            $key = self::$JIE_QI_IN_USE[$i];
            $d = $this->jieQi[$key];
            if ($d->getYear() === $this->solar->getYear() && $d->getMonth() === $this->solar->getMonth() && $d->getDay() === $this->solar->getDay()) {
                return $this->convertJieQi($key);
            }
        }
        return '';
    }

    /**
     * 获取气
     *
     * @return string 气
     */
    public function getQi(): string
    {
        for ($i = 1, $j = count(self::$JIE_QI_IN_USE); $i < $j; $i += 2) {
            $key = self::$JIE_QI_IN_USE[$i];
            $d = $this->jieQi[$key];
            if ($d->getYear() === $this->solar->getYear() && $d->getMonth() === $this->solar->getMonth() && $d->getDay() === $this->solar->getDay()) {
                return $this->convertJieQi($key);
            }
        }
        return '';
    }

    /**
     * 获取星期，0代表周日，1代表周一
     *
     * @return int 0123456
     */
    public function getWeek(): int
    {
        return $this->weekIndex;
    }

    /**
     * 获取星期的中文
     *
     * @return string 日一二三四五六
     */
    public function getWeekInChinese(): string
    {
        return SolarUtil::$week[$this->getWeek()];
    }

    /**
     * 获取宿
     *
     * @return string 宿
     */
    public function getXiu(): string
    {
        return LunarUtil::$xiu[$this->getDayZhi() . $this->getWeek()];
    }

    /**
     * 获取宿吉凶
     *
     * @return string 吉/凶
     */
    public function getXiuLuck(): string
    {
        return LunarUtil::$xiu_luck[$this->getXiu()];
    }

    /**
     * 获取宿歌诀
     *
     * @return string 宿歌诀
     */
    public function getXiuSong(): string
    {
        return LunarUtil::$xiu_song[$this->getXiu()];
    }

    /**
     * 获取政
     *
     * @return string 政
     */
    public function getZheng(): string
    {
        return LunarUtil::$zheng[$this->getXiu()];
    }

    /**
     * 获取动物
     * @return string 动物
     */
    public function getAnimal(): string
    {
        return LunarUtil::$animal[$this->getXiu()];
    }

    /**
     * 获取宫
     * @return string 宫
     */
    public function getGong(): string
    {
        return LunarUtil::$gong[$this->getXiu()];
    }

    /**
     * 获取兽
     * @return string 兽
     */
    public function getShou(): string
    {
        return LunarUtil::$shou[$this->getGong()];
    }

    /**
     * 获取节日，有可能一天会有多个节日
     *
     * @return string[] 节日列表，如春节
     */
    public function getFestivals(): array
    {
        $l = [];
        $key = $this->month . '-' . $this->day;
        if (!empty(LunarUtil::$festival[$key])) {
            $l[] = LunarUtil::$festival[$key];
        }
        if (abs($this->month) === 12 && $this->day >= 29 && $this->year != $this->next(1)->getYear()) {
            $l[] = '除夕';
        }
        return $l;
    }

    /**
     * 获取非正式的节日，有可能一天会有多个节日
     *
     * @return string[] 非正式的节日列表，如中元节
     */
    public function getOtherFestivals(): array
    {
        $l = [];
        $key = $this->month . '-' . $this->day;
        if (!empty(LunarUtil::$other_festival[$key])) {
            foreach (LunarUtil::$other_festival[$key] as $f) {
                $l[] = $f;
            }
        }
        $jq = $this->jieQi['清明'];
        $solarYmd = $this->solar->toYmd();
        if (strcmp($solarYmd, $jq->next(-1)->toYmd()) === 0) {
            $l[] = '寒食节';
        }
        $jq = $this->jieQi['立春'];
        $offset = 4 - $jq->getLunar()->getDayGanIndex();
        if ($offset < 0) {
            $offset += 10;
        }
        if (strcmp($solarYmd, $jq->next($offset + 40)->toYmd()) === 0) {
            $l[] = '春社';
        }
        $jq = $this->jieQi['立秋'];
        $offset = 4 - $jq->getLunar()->getDayGanIndex();
        if ($offset < 0) {
            $offset += 10;
        }
        if (strcmp($solarYmd, $jq->next($offset + 40)->toYmd()) === 0) {
            $l[] = '秋社';
        }
        return $l;
    }

    /**
     * 获取彭祖百忌天干
     * @return string 彭祖百忌天干
     */
    public function getPengZuGan(): string
    {
        return LunarUtil::$peng_zu_gan[$this->dayGanIndex + 1];
    }

    /**
     * 获取彭祖百忌地支
     * @return string 彭祖百忌地支
     */
    public function getPengZuZhi(): string
    {
        return LunarUtil::$peng_zu_zhi[$this->dayZhiIndex + 1];
    }

    /**
     * 获取日喜神方位
     * @return string 喜神方位，如艮
     */
    public function getPositionXi(): string
    {
        return $this->getDayPositionXi();
    }

    /**
     * 获取日喜神方位描述
     * @return string 喜神方位描述，如东北
     */
    public function getPositionXiDesc(): string
    {
        return $this->getDayPositionXiDesc();
    }

    /**
     * 获取日喜神方位
     * @return string 喜神方位，如艮
     */
    public function getDayPositionXi(): string
    {
        return LunarUtil::$position_xi[$this->dayGanIndex + 1];
    }

    /**
     * 获取日喜神方位描述
     * @return string 喜神方位描述，如东北
     */
    public function getDayPositionXiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionXi()];
    }

    /**
     * 获取时辰喜神方位
     * @return string 喜神方位，如艮
     */
    public function getTimePositionXi(): string
    {
        return LunarUtil::$position_xi[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰喜神方位描述
     * @return string 喜神方位描述，如东北
     */
    public function getTimePositionXiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getTimePositionXi()];
    }

    /**
     * 获取日阳贵神方位
     * @return string 阳贵神方位，如艮
     */
    public function getPositionYangGui(): string
    {
        return $this->getDayPositionYangGui();
    }

    /**
     * 获取日阳贵神方位描述
     * @return string 阳贵神方位描述，如东北
     */
    public function getPositionYangGuiDesc(): string
    {
        return $this->getDayPositionYangGuiDesc();
    }

    /**
     * 获取日阳贵神方位
     * @return string 阳贵神方位，如艮
     */
    public function getDayPositionYangGui(): string
    {
        return LunarUtil::$position_yang_gui[$this->dayGanIndex + 1];
    }

    /**
     * 获取日阳贵神方位描述
     * @return string 阳贵神方位描述，如东北
     */
    public function getDayPositionYangGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionYangGui()];
    }

    /**
     * 获取时辰阳贵神方位
     * @return string 阳贵神方位，如艮
     */
    public function getTimePositionYangGui(): string
    {
        return LunarUtil::$position_yang_gui[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰阳贵神方位描述
     * @return string 阳贵神方位描述，如东北
     */
    public function getTimePositionYangGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getTimePositionYangGui()];
    }

    /**
     * 获取日阴贵神方位
     * @return string 阴贵神方位，如艮
     */
    public function getPositionYinGui(): string
    {
        return $this->getDayPositionYinGui();
    }

    /**
     * 获取日阴贵神方位描述
     * @return string 阴贵神方位描述，如东北
     */
    public function getPositionYinGuiDesc(): string
    {
        return $this->getDayPositionYinGuiDesc();
    }

    /**
     * 获取日阴贵神方位
     * @return string 阴贵神方位，如艮
     */
    public function getDayPositionYinGui(): string
    {
        return LunarUtil::$position_yin_gui[$this->dayGanIndex + 1];
    }

    /**
     * 获取日阴贵神方位描述
     * @return string 阴贵神方位描述，如东北
     */
    public function getDayPositionYinGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionYinGui()];
    }

    /**
     * 获取时辰阴贵神方位
     * @return string 阴贵神方位，如艮
     */
    public function getTimePositionYinGui(): string
    {
        return LunarUtil::$position_yin_gui[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰阴贵神方位描述
     * @return string 阴贵神方位描述，如东北
     */
    public function getTimePositionYinGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getTimePositionYinGui()];
    }

    /**
     * 获取日福神方位
     * @return string 福神方位，如艮
     */
    public function getPositionFu(): string
    {
        return $this->getDayPositionFu();
    }

    /**
     * 获取日福神方位描述
     * @return string 福神方位描述，如东北
     */
    public function getPositionFuDesc(): string
    {
        return $this->getDayPositionFuDesc();
    }

    /**
     * 获取日福神方位
     * @param int $sect 流派，可选1或2。（默认流派2）
     * @return string 福神方位，如艮
     */
    public function getDayPositionFu(int $sect = 2): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;
        return $fu[$this->dayGanIndex + 1];
    }

    /**
     * 获取日福神方位
     * @param int $sect 流派，可选1或2
     * @return string 福神方位，如艮
     * @deprecated 1.4.1 废弃，请使用getDayPositionFu方法
     */
    public function getDayPositionFuBySect(int $sect): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;
        return $fu[$this->dayGanIndex + 1];
    }

    /**
     * 获取日福神方位描述
     * @param int $sect 流派，可选1或2。（默认流派2）
     * @return string 福神方位描述，如东北
     */
    public function getDayPositionFuDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionFu($sect)];
    }

    /**
     * 获取日福神方位描述
     * @param int $sect 流派，可选1或2
     * @return string 福神方位描述，如东北
     * @deprecated 1.4.1 废弃，请使用getDayPositionFuDesc方法
     */
    public function getDayPositionFuDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionFu($sect)];
    }

    /**
     * 获取时辰福神方位
     * @param int $sect 流派，可选1或2。（默认流派2）
     * @return string 福神方位，如艮
     */
    public function getTimePositionFu(int $sect = 2): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;
        return $fu[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰福神方位
     * @param int $sect 流派，可选1或2
     * @return string 福神方位，如艮
     * @deprecated 1.4.1 废弃，请使用getTimePositionFu方法
     */
    public function getTimePositionFuBySect(int $sect): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;
        return $fu[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰福神方位描述
     * @param int $sect 流派，可选1或2。（默认流派2）
     * @return string 福神方位描述，如东北
     */
    public function getTimePositionFuDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getTimePositionFu($sect)];
    }

    /**
     * 获取时辰福神方位描述
     * @param int $sect 流派，可选1或2
     * @return string 福神方位描述，如东北
     * @deprecated 1.4.1 废弃，请使用getTimePositionFuDesc方法
     */
    public function getTimePositionFuDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getTimePositionFu($sect)];
    }

    /**
     * 获取日财神方位
     * @return string 财神方位，如艮
     */
    public function getPositionCai(): string
    {
        return $this->getDayPositionCai();
    }

    /**
     * 获取日财神方位描述
     * @return string 财神方位描述，如东北
     */
    public function getPositionCaiDesc(): string
    {
        return $this->getDayPositionCaiDesc();
    }

    /**
     * 获取日财神方位
     * @return string 财神方位，如艮
     */
    public function getDayPositionCai(): string
    {
        return LunarUtil::$position_cai[$this->dayGanIndex + 1];
    }

    /**
     * 获取日财神方位描述
     * @return string 财神方位描述，如东北
     */
    public function getDayPositionCaiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionCai()];
    }

    /**
     * 获取时辰财神方位
     * @return string 财神方位，如艮
     */
    public function getTimePositionCai(): string
    {
        return LunarUtil::$position_cai[$this->timeGanIndex + 1];
    }

    /**
     * 获取时辰财神方位描述
     * @return string 财神方位描述，如东北
     */
    public function getTimePositionCaiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getTimePositionCai()];
    }

    /**
     * 按流派获取年太岁方位
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return string 方位，如艮
     */
    public function _getYearPositionTaiSuiBySect(int $sect): string
    {
        $yearZhiIndex = match ($sect) {
            1 => $this->yearZhiIndex,
            3 => $this->yearZhiIndexExact,
            default => $this->yearZhiIndexByLiChun,
        };
        return LunarUtil::$position_tai_sui_year[$yearZhiIndex];
    }

    /**
     * 获取年太岁方位
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return string 方位，如艮
     */
    public function getYearPositionTaiSui(int $sect = 2): string
    {
        return $this->_getYearPositionTaiSuiBySect($sect);
    }

    /**
     * @deprecated 1.4.1 废弃，请使用getYearPositionTaiSui方法
     */
    public function getYearPositionTaiSuiBySect(int $sect): string
    {
        return $this->_getYearPositionTaiSuiBySect($sect);
    }

    /**
     * 获取年太岁方位描述
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return string 方位描述，如东北
     */
    public function getYearPositionTaiSuiDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getYearPositionTaiSui($sect)];
    }

    /**
     * @deprecated 1.4.1 废弃，请使用getYearPositionTaiSuiDesc方法
     */
    public function getYearPositionTaiSuiDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getYearPositionTaiSui($sect)];
    }

    /**
     * 计算月太岁方位
     *
     * @param int $monthZhiIndex 月地支下标（0–11）
     * @param int $monthGanIndex 月天干下标（0–9）
     * @return string 方位，如艮
     */
    protected function _getMonthPositionTaiSui(int $monthZhiIndex, int $monthGanIndex): string
    {
        $m = $monthZhiIndex - LunarUtil::$base_month_zhi_index;
        if ($m < 0) {
            $m += 12;
        }
        return match ($m) {
            0, 4, 8 => '艮',
            2, 6, 10 => '坤',
            3, 7, 11 => '巽',
            default => LunarUtil::$position_gan[$monthGanIndex],
        };
    }

    /**
     * 按流派获取月太岁方位
     *
     * @param int $sect 流派：1以节交接当天起算月，2同1（默认），3以节交接时刻起算月
     * @return string 方位，如艮
     */
    public function _getMonthPositionTaiSuiBySect(int $sect): string
    {
        switch ($sect) {
            case 3:
                $monthZhiIndex = $this->monthZhiIndexExact;
                $monthGanIndex = $this->monthGanIndexExact;
                break;
            default:
                $monthZhiIndex = $this->monthZhiIndex;
                $monthGanIndex = $this->monthGanIndex;
        }
        return $this->_getMonthPositionTaiSui($monthZhiIndex, $monthGanIndex);
    }

    /**
     * @deprecated 1.4.1 废弃，请使用getMonthPositionTaiSui方法
     */
    public function getMonthPositionTaiSuiBySect(int $sect): string
    {
        return $this->_getMonthPositionTaiSuiBySect($sect);
    }

    /**
     * 获取月太岁方位
     *
     * @param int $sect 流派：1以节交接当天起算月，2同1（默认），3以节交接时刻起算月
     * @return string 方位，如艮
     */
    public function getMonthPositionTaiSui(int $sect = 2): string
    {
        return $this->_getMonthPositionTaiSuiBySect($sect);
    }

    /**
     * 获取月太岁方位描述
     *
     * @param int $sect 流派：1以节交接当天起算月，2同1（默认），3以节交接时刻起算月
     * @return string 方位描述，如东北
     */
    public function getMonthPositionTaiSuiDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getMonthPositionTaiSui($sect)];
    }

    /**
     * @deprecated 1.4.1 废弃，请使用getMonthPositionTaiSuiDesc方法
     */
    public function getMonthPositionTaiSuiDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getMonthPositionTaiSui($sect)];
    }

    /**
     * 计算日太岁方位
     *
     * @param string $dayInGanZhi 日干支
     * @param int $yearZhiIndex 年地支下标（0–11）
     * @return string 方位，如震
     */
    protected function _getDayPositionTaiSui(string $dayInGanZhi, int $yearZhiIndex): string
    {
        if (str_contains('甲子,乙丑,丙寅,丁卯,戊辰,己巳', $dayInGanZhi)) {
            $p = '震';
        } else if (str_contains('丙子,丁丑,戊寅,己卯,庚辰,辛巳', $dayInGanZhi)) {
            $p = '离';
        } else if (str_contains('戊子,己丑,庚寅,辛卯,壬辰,癸巳', $dayInGanZhi)) {
            $p = '中';
        } else if (str_contains('庚子,辛丑,壬寅,癸卯,甲辰,乙巳', $dayInGanZhi)) {
            $p = '兑';
        } else if (str_contains('壬子,癸丑,甲寅,乙卯,丙辰,丁巳', $dayInGanZhi)) {
            $p = '坎';
        } else {
            $p = LunarUtil::$position_tai_sui_year[$yearZhiIndex];
        }
        return $p;
    }

    /**
     * 按流派获取日太岁方位
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return string 方位，如震
     */
    public function _getDayPositionTaiSuiBySect(int $sect): string
    {
        switch ($sect) {
            case 1:
                $dayInGanZhi = $this->getDayInGanZhi();
                $yearZhiIndex = $this->yearZhiIndex;
                break;
            case 3:
                $dayInGanZhi = $this->getDayInGanZhi();
                $yearZhiIndex = $this->yearZhiIndexExact;
                break;
            default:
                $dayInGanZhi = $this->getDayInGanZhiExact2();
                $yearZhiIndex = $this->yearZhiIndexByLiChun;
        }
        return $this->_getDayPositionTaiSui($dayInGanZhi, $yearZhiIndex);
    }

    /**
     * @deprecated 1.4.1 废弃，请使用getDayPositionTaiSui方法
     */
    public function getDayPositionTaiSuiBySect(int $sect): string
    {
        return $this->_getDayPositionTaiSuiBySect($sect);
    }

    /**
     * 获取日太岁方位
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return string 方位，如震
     */
    public function getDayPositionTaiSui(int $sect = 2): string
    {
        return $this->_getDayPositionTaiSuiBySect($sect);
    }

    /**
     * 获取日太岁方位描述
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return string 方位描述，如东北
     */
    public function getDayPositionTaiSuiDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionTaiSui($sect)];
    }

    /**
     * @deprecated 1.4.1 废弃，请使用getDayPositionTaiSuiDesc方法
     */
    public function getDayPositionTaiSuiDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getDayPositionTaiSui($sect)];
    }

    /**
     * 获取冲
     * @return string 冲，如申
     */
    public function getChong(): string
    {
        return $this->getDayChong();
    }

    /**
     * 获取日冲
     * @return string 日冲，如申
     */
    public function getDayChong(): string
    {
        return LunarUtil::$chong[$this->dayZhiIndex];
    }

    /**
     * 获取时冲
     * @return string 时冲，如申
     */
    public function getTimeChong(): string
    {
        return LunarUtil::$chong[$this->timeZhiIndex];
    }

    /**
     * 获取无情之克的冲天干
     * @return string 无情之克的冲天干，如甲
     */
    public function getChongGan(): string
    {
        return $this->getDayChongGan();
    }

    /**
     * 获取无情之克的日冲天干
     * @return string 无情之克的日冲天干，如甲
     */
    public function getDayChongGan(): string
    {
        return LunarUtil::$chong_gan[$this->dayGanIndex];
    }

    /**
     * 获取无情之克的时冲天干
     * @return string 无情之克的时冲天干，如甲
     */
    public function getTimeChongGan(): string
    {
        return LunarUtil::$chong_gan[$this->timeGanIndex];
    }

    /**
     * 获取有情之克的冲天干
     * @return string 有情之克的冲天干，如甲
     */
    public function getChongGanTie(): string
    {
        return $this->getDayChongGanTie();
    }

    /**
     * 获取有情之克的日冲天干
     * @return string 有情之克的日冲天干，如甲
     */
    public function getDayChongGanTie(): string
    {
        return LunarUtil::$chong_gan_tie[$this->dayGanIndex];
    }

    /**
     * 获取有情之克的时冲天干
     * @return string 有情之克的时冲天干，如甲
     */
    public function getTimeChongGanTie(): string
    {
        return LunarUtil::$chong_gan_tie[$this->timeGanIndex];
    }

    /**
     * 获取冲生肖
     * @return string 冲生肖，如猴
     */
    public function getChongShengXiao(): string
    {
        return $this->getDayChongShengXiao();
    }

    /**
     * 获取日冲生肖
     * @return string 日冲生肖，如猴
     */
    public function getDayChongShengXiao(): string
    {
        $chong = $this->getDayChong();
        for ($i = 0, $j = count(LunarUtil::$zhi); $i < $j; $i++) {
            if (strcmp(LunarUtil::$zhi[$i], $chong) === 0) {
                return LunarUtil::$sheng_xiao[$i];
            }
        }
        return '';
    }

    /**
     * 获取时冲生肖
     * @return string 时冲生肖，如猴
     */
    public function getTimeChongShengXiao(): string
    {
        $chong = $this->getTimeChong();
        for ($i = 0, $j = count(LunarUtil::$zhi); $i < $j; $i++) {
            if (strcmp(LunarUtil::$zhi[$i], $chong) === 0) {
                return LunarUtil::$sheng_xiao[$i];
            }
        }
        return '';
    }

    /**
     * 获取冲描述
     * @return string 冲描述，如(壬申)猴
     */
    public function getChongDesc(): string
    {
        return $this->getDayChongDesc();
    }

    /**
     * 获取日冲描述
     * @return string 日冲描述，如(壬申)猴
     */
    public function getDayChongDesc(): string
    {
        return '(' . $this->getDayChongGan() . $this->getDayChong() . ')' . $this->getDayChongShengXiao();
    }

    /**
     * 获取时冲描述
     * @return string 时冲描述，如(壬申)猴
     */
    public function getTimeChongDesc(): string
    {
        return '(' . $this->getTimeChongGan() . $this->getTimeChong() . ')' . $this->getTimeChongShengXiao();
    }

    /**
     * 获取煞
     * @return string 煞，如北
     */
    public function getSha(): string
    {
        return $this->getDaySha();
    }

    /**
     * 获取日煞
     * @return string 日煞，如北
     */
    public function getDaySha(): string
    {
        return LunarUtil::$sha[$this->getDayZhi()];
    }

    /**
     * 获取时煞
     * @return string 时煞，如北
     */
    public function getTimeSha(): string
    {
        return LunarUtil::$sha[$this->getTimeZhi()];
    }

    /**
     * 获取年纳音
     * @return string 年纳音，如剑锋金
     */
    public function getYearNaYin(): string
    {
        return LunarUtil::$nayin[$this->getYearInGanZhi()];
    }

    /**
     * 获取月纳音
     * @return string 月纳音，如剑锋金
     */
    public function getMonthNaYin(): string
    {
        return LunarUtil::$nayin[$this->getMonthInGanZhi()];
    }

    /**
     * 获取日纳音
     * @return string 日纳音，如剑锋金
     */
    public function getDayNaYin(): string
    {
        return LunarUtil::$nayin[$this->getDayInGanZhi()];
    }

    /**
     * 获取时辰纳音
     * @return string 时辰纳音，如剑锋金
     */
    public function getTimeNaYin(): string
    {
        return LunarUtil::$nayin[$this->getTimeInGanZhi()];
    }

    /**
     * 获取八字，男性也称乾造，女性也称坤造（以立春交接时刻作为新年的开始）
     * @return string[] 八字（男性也称乾造，女性也称坤造）
     */
    public function getBaZi(): array
    {
        $baZi = $this->getEightChar();
        $l = [];
        $l[] = $baZi->getYear();
        $l[] = $baZi->getMonth();
        $l[] = $baZi->getDay();
        $l[] = $baZi->getTime();
        return $l;
    }

    /**
     * 获取八字五行
     * @return string[] 八字五行
     */
    public function getBaZiWuXing(): array
    {
        $baZi = $this->getEightChar();
        $l = [];
        $l[] = $baZi->getYearWuXing();
        $l[] = $baZi->getMonthWuXing();
        $l[] = $baZi->getDayWuXing();
        $l[] = $baZi->getTimeWuXing();
        return $l;
    }

    /**
     * 获取八字纳音
     * @return string[] 八字纳音
     */
    public function getBaZiNaYin(): array
    {
        $baZi = $this->getEightChar();
        $l = [];
        $l[] = $baZi->getYearNaYin();
        $l[] = $baZi->getMonthNaYin();
        $l[] = $baZi->getDayNaYin();
        $l[] = $baZi->getTimeNaYin();
        return $l;
    }

    /**
     * 获取八字天干十神，日柱十神为日主，其余三柱根据天干十神表查询
     * @return string[] 八字天干十神
     */
    public function getBaZiShiShenGan(): array
    {
        $baZi = $this->getEightChar();
        $l = [];
        $l[] = $baZi->getYearShiShenGan();
        $l[] = $baZi->getMonthShiShenGan();
        $l[] = $baZi->getDayShiShenGan();
        $l[] = $baZi->getTimeShiShenGan();
        return $l;
    }

    /**
     * 获取八字地支十神，根据地支十神表查询
     * @return string[] 八字地支十神
     */
    public function getBaZiShiShenZhi(): array
    {
        $baZi = $this->getEightChar();
        $yearShiShenZhi = $baZi->getYearShiShenZhi();
        $monthShiShenZhi = $baZi->getMonthShiShenZhi();
        $dayShiShenZhi = $baZi->getDayShiShenZhi();
        $timeShiShenZhi = $baZi->getTimeShiShenZhi();
        $l = [];
        $l[] = $yearShiShenZhi[0];
        $l[] = $monthShiShenZhi[0];
        $l[] = $dayShiShenZhi[0];
        $l[] = $timeShiShenZhi[0];
        return $l;
    }

    /**
     * 获取八字年支十神
     * @return string[] 八字年支十神
     */
    public function getBaZiShiShenYearZhi(): array
    {
        return $this->getEightChar()->getYearShiShenZhi();
    }

    /**
     * 获取八字月支十神
     * @return string[] 八字月支十神
     */
    public function getBaZiShiShenMonthZhi(): array
    {
        return $this->getEightChar()->getMonthShiShenZhi();
    }

    /**
     * 获取八字日支十神
     * @return string[] 八字日支十神
     */
    public function getBaZiShiShenDayZhi(): array
    {
        return $this->getEightChar()->getDayShiShenZhi();
    }

    /**
     * 获取八字时支十神
     * @return string[] 八字时支十神
     */
    public function getBaZiShiShenTimeZhi(): array
    {
        return $this->getEightChar()->getTimeShiShenZhi();
    }

    /**
     * 获取十二执星：建、除、满、平、定、执、破、危、成、收、开、闭。当月支与日支相同即为建，依次类推
     * @return string 执星
     */
    public function getZhiXing(): string
    {
        $offset = $this->dayZhiIndex - $this->monthZhiIndex;
        if ($offset < 0) {
            $offset += 12;
        }
        return LunarUtil::$zhi_xing[$offset + 1];
    }

    /**
     * 获取值日天神
     * @return string 值日天神
     */
    public function getDayTianShen(): string
    {
        return LunarUtil::$tian_shen[($this->dayZhiIndex + LunarUtil::$zhi_tian_shen_offset[$this->getMonthZhi()]) % 12 + 1];
    }

    /**
     * 获取值时天神
     * @return string 值时天神
     */
    public function getTimeTianShen(): string
    {
        return LunarUtil::$tian_shen[($this->timeZhiIndex + LunarUtil::$zhi_tian_shen_offset[$this->getDayZhiExact()]) % 12 + 1];
    }

    /**
     * 获取值日天神类型：黄道/黑道
     * @return string 值日天神类型：黄道/黑道
     */
    public function getDayTianShenType(): string
    {
        return LunarUtil::$tian_shen_type[$this->getDayTianShen()];
    }

    /**
     * 获取值时天神类型：黄道/黑道
     * @return string 值时天神类型：黄道/黑道
     */
    public function getTimeTianShenType(): string
    {
        return LunarUtil::$tian_shen_type[$this->getTimeTianShen()];
    }

    /**
     * 获取值日天神吉凶
     * @return string 吉/凶
     */
    public function getDayTianShenLuck(): string
    {
        return LunarUtil::$tian_shen_type_luck[$this->getDayTianShenType()];
    }

    /**
     * 获取值时天神吉凶
     * @return string 吉/凶
     */
    public function getTimeTianShenLuck(): string
    {
        return LunarUtil::$tian_shen_type_luck[$this->getTimeTianShenType()];
    }

    /**
     * 获取逐日胎神方位
     * @return string 逐日胎神方位
     */
    public function getDayPositionTai(): string
    {
        return LunarUtil::$position_tai_day[LunarUtil::getJiaZiIndex($this->getDayInGanZhi())];
    }

    /**
     * 获取逐月胎神方位，闰月无
     * @return string 逐月胎神方位
     */
    public function getMonthPositionTai(): string
    {
        if ($this->month < 0) {
            return '';
        }
        return LunarUtil::$position_tai_month[$this->month - 1];
    }

    /**
     * 获取每日宜
     * @param int $sect 流派，1以节交接当天起算月，2以节交接时刻起算月。默认流派1
     * @return string[] 宜
     */
    public function getDayYi(int $sect = 1): array
    {
        return LunarUtil::getDayYi(2 == $sect ? $this->getMonthInGanZhiExact() : $this->getMonthInGanZhi(), $this->getDayInGanZhi());
    }

    /**
     * 获取时宜
     * @return string[] 宜
     */
    public function getTimeYi(): array
    {
        return LunarUtil::getTimeYi($this->getDayInGanZhiExact(), $this->getTimeInGanZhi());
    }

    /**
     * 获取每日忌
     * @param int $sect 流派，1以节交接当天起算月，2以节交接时刻起算月。默认流派1
     * @return string[] 忌
     */
    public function getDayJi(int $sect = 1): array
    {
        return LunarUtil::getDayJi(2 == $sect ? $this->getMonthInGanZhiExact() : $this->getMonthInGanZhi(), $this->getDayInGanZhi());
    }

    /**
     * 获取时忌
     * @return string[] 忌
     */
    public function getTimeJi(): array
    {
        return LunarUtil::getTimeJi($this->getDayInGanZhiExact(), $this->getTimeInGanZhi());
    }

    /**
     * 获取日吉神（宜趋），如果没有，返回['无']
     * @return string[] 吉神
     */
    public function getDayJiShen(): array
    {
        return LunarUtil::getDayJiShen($this->getMonth(), $this->getDayInGanZhi());
    }

    /**
     * 获取日凶煞（宜忌），如果没有，返回['无']
     * @return string[] 凶煞
     */
    public function getDayXiongSha(): array
    {
        return LunarUtil::getDayXiongSha($this->getMonth(), $this->getDayInGanZhi());
    }

    /**
     * 获取月相
     * @return string 月相
     */
    public function getYueXiang(): string
    {
        return LunarUtil::$yue_xiang[$this->getDay()];
    }

    /**
     * 计算值年九星
     *
     * @param string $yearInGanZhi 年干支
     * @return NineStar 值年九星
     */
    protected function _getYearNineStar(string $yearInGanZhi): NineStar
    {
        $indexExact = LunarUtil::getJiaZiIndex($yearInGanZhi) + 1;
        $index = LunarUtil::getJiaZiIndex($this->getYearInGanZhi()) + 1;
        $yearOffset = $indexExact - $index;
        if ($yearOffset > 1) {
            $yearOffset -= 60;
        } else if ($yearOffset < -1) {
            $yearOffset += 60;
        }
        $yuan = (int)(($this->year + $yearOffset + 2696) / 60) % 3;
        $offset = (62 + $yuan * 3 - $indexExact) % 9;
        if (0 === $offset) {
            $offset = 9;
        }
        return NineStar::fromIndex($offset - 1);
    }

    /**
     * 按流派获取值年九星
     *
     * @param int $sect 流派：1以正月初一为起点，2以立春当天为起点（默认），3以立春交接时刻为起点
     * @return NineStar 值年九星
     */
    public function _getYearNineStarBySect(int $sect): NineStar
    {
        $yearInGanZhi = match ($sect) {
            1 => $this->getYearInGanZhi(),
            3 => $this->getYearInGanZhiExact(),
            default => $this->getYearInGanZhiByLiChun(),
        };
        return $this->_getYearNineStar($yearInGanZhi);
    }

    /**
     * @deprecated 1.4.1 已废弃，请使用getYearNineStar方法
     */
    public function getYearNineStarBySect(int $sect): NineStar
    {
        return $this->_getYearNineStarBySect($sect);
    }

    /**
     * 获取值年九星（流年紫白星起例歌诀：年上吉星论甲子，逐年星逆中宫起；上中下作三元汇，一上四中七下兑。）
     * @return NineStar 值年九星
     */
    public function getYearNineStar(int $sect = 2): NineStar
    {
        return $this->_getYearNineStarBySect($sect);
    }

    /**
     * 计算值月九星
     *
     * @param int $yearZhiIndex 年地支下标（0–11）
     * @param int $monthZhiIndex 月地支下标（0–11）
     * @return NineStar 值月九星
     */
    public function _getMonthNineStar(int $yearZhiIndex, int $monthZhiIndex): NineStar
    {
        $index = $yearZhiIndex % 3;
        $n = 27 - ($index * 3);
        if ($monthZhiIndex < LunarUtil::$base_month_zhi_index) {
            $n -= 3;
        }
        $offset = ($n - $monthZhiIndex) % 9;
        return NineStar::fromIndex($offset);
    }

    /**
     * 按流派获取值月九星
     *
     * @param int $sect 流派：1以节交接当天起算月，2以立春当天起算年（默认），3以节交接时刻起算月
     * @return NineStar 值月九星
     */
    public function _getMonthNineStarBySect(int $sect): NineStar
    {
        switch ($sect) {
            case 1:
                $yearZhiIndex = $this->yearZhiIndex;
                $monthZhiIndex = $this->monthZhiIndex;
                break;
            case 3:
                $yearZhiIndex = $this->yearZhiIndexExact;
                $monthZhiIndex = $this->monthZhiIndexExact;
                break;
            default:
                $yearZhiIndex = $this->yearZhiIndexByLiChun;
                $monthZhiIndex = $this->monthZhiIndex;
        }
        return $this->_getMonthNineStar($yearZhiIndex, $monthZhiIndex);
    }

    /**
     * @deprecated 1.4.1 已废弃，请使用getMonthNineStar方法
     */
    public function getMonthNineStarBySect(int $sect): NineStar
    {
        return $this->_getMonthNineStarBySect($sect);
    }

    /**
     * 获取值月九星（月紫白星歌诀：子午卯酉八白起，寅申巳亥二黑求，辰戌丑未五黄中。）
     * @return NineStar 值月九星
     */
    public function getMonthNineStar(int $sect = 2): NineStar
    {
        return $this->_getMonthNineStarBySect($sect);
    }

    /**
     * 获取值日九星（日家紫白星歌诀：日家白法不难求，二十四气六宫周；冬至雨水及谷雨，阳顺一七四中游；夏至处暑霜降后，九三六星逆行求。）
     * @return NineStar 值日九星
     */
    public function getDayNineStar(): NineStar
    {
        $solarYmd = $this->solar->toYmd();
        $dongZhi = $this->jieQi['冬至'];
        $dongZhi2 = $this->jieQi['DONG_ZHI'];
        $xiaZhi = $this->jieQi['夏至'];
        $dongZhiIndex = LunarUtil::getJiaZiIndex($dongZhi->getLunar()->getDayInGanZhi());
        $dongZhiIndex2 = LunarUtil::getJiaZiIndex($dongZhi2->getLunar()->getDayInGanZhi());
        $xiaZhiIndex = LunarUtil::getJiaZiIndex($xiaZhi->getLunar()->getDayInGanZhi());
        if ($dongZhiIndex > 29) {
            $solarShunBai = $dongZhi->next(60 - $dongZhiIndex);
        } else {
            $solarShunBai = $dongZhi->next(-$dongZhiIndex);
        }
        $solarShunBaiYmd = $solarShunBai->toYmd();
        if ($dongZhiIndex2 > 29) {
            $solarShunBai2 = $dongZhi2->next(60 - $dongZhiIndex2);
        } else {
            $solarShunBai2 = $dongZhi2->next(-$dongZhiIndex2);
        }
        $solarShunBaiYmd2 = $solarShunBai2->toYmd();
        if ($xiaZhiIndex > 29) {
            $solarNiZi = $xiaZhi->next(60 - $xiaZhiIndex);
        } else {
            $solarNiZi = $xiaZhi->next(-$xiaZhiIndex);
        }
        $solarNiZiYmd = $solarNiZi->toYmd();
        $offset = 0;
        if (strcmp($solarYmd, $solarShunBaiYmd) >= 0 && strcmp($solarYmd, $solarNiZiYmd) < 0) {
            $offset = $this->solar->subtract($solarShunBai) % 9;
        } else if (strcmp($solarYmd, $solarNiZiYmd) >= 0 && strcmp($solarYmd, $solarShunBaiYmd2) < 0) {
            $offset = 8 - ($this->solar->subtract($solarNiZi) % 9);
        } else if (strcmp($solarYmd, $solarShunBaiYmd2) >= 0) {
            $offset = $this->solar->subtract($solarShunBai2) % 9;
        } else if (strcmp($solarYmd, $solarShunBaiYmd) < 0) {
            $offset = (8 + $solarShunBai->subtract($this->solar)) % 9;
        }
        return NineStar::fromIndex($offset);
    }

    /**
     * 获取值时九星（时家紫白星歌诀：三元时白最为佳，冬至阳生顺莫差，孟日七宫仲一白，季日四绿发萌芽，每把时辰起甲子，本时星耀照光华，时星移入中宫去，顺飞八方逐细查。夏至阴生逆回首，孟归三碧季加六，仲在九宫时起甲，依然掌中逆轮跨。）
     * @return NineStar 值时九星
     */
    public function getTimeNineStar(): NineStar
    {
        //顺逆
        $solarYmd = $this->solar->toYmd();
        $asc = false;
        if (strcmp($solarYmd, $this->jieQi['冬至']->toYmd()) >= 0 && strcmp($solarYmd, $this->jieQi['夏至']->toYmd()) < 0) {
            $asc = true;
        } else if (strcmp($solarYmd, $this->jieQi['DONG_ZHI']->toYmd()) >= 0) {
            $asc = true;
        }
        $start = $asc ? 6 : 2;
        $dayZhi = $this->getDayZhi();
        if (str_contains('子午卯酉', $dayZhi)) {
            $start = $asc ? 0 : 8;
        } else if (str_contains('辰戌丑未', $dayZhi)) {
            $start = $asc ? 3 : 5;
        }
        $index = $asc ? $start + $this->timeZhiIndex : $start + 9 - $this->timeZhiIndex;
        return NineStar::fromIndex($index % 9);
    }

    /**
     * 获取节气表（节气名称:公历），节气交接时刻精确到秒，以冬至开头，按先后顺序排列
     * @return Solar[] 节气表
     */
    public function getJieQiTable(): array
    {
        return $this->jieQi;
    }

    /**
     * 获取最近的节气，如果未找到匹配的，返回null
     * @param $forward bool 是否顺推，true为顺推，false为逆推
     * @param $conditions array|null 过滤条件，如果设置过滤条件，仅返回匹配该名称的
     * @param $wholeDay bool 是否按天计
     * @return JieQi|null 节气
     */
    protected function getNearJieQi(bool $forward, ?array $conditions, bool $wholeDay): ?JieQi
    {
        $name = null;
        $near = null;
        $filter = null != $conditions && count($conditions) > 0;
        $today = $wholeDay ? $this->solar->toYmd() : $this->solar->toYmdHms();
        foreach ($this->jieQi as $key => $solar) {
            $jq = $this->convertJieQi($key);
            if ($filter) {
                if (!in_array($jq, $conditions)) {
                    continue;
                }
            }
            $day = $wholeDay ? $solar->toYmd() : $solar->toYmdHms();
            if ($forward) {
                if (strcmp($day, $today) <= 0) {
                    continue;
                }
                if (null == $near) {
                    $name = $jq;
                    $near = $solar;
                } else {
                    $nearDay = $wholeDay ? $near->toYmd() : $near->toYmdHms();
                    if (strcmp($day, $nearDay) < 0) {
                        $name = $jq;
                        $near = $solar;
                    }
                }
            } else {
                if (strcmp($day, $today) > 0) {
                    continue;
                }
                if (null == $near) {
                    $name = $jq;
                    $near = $solar;
                } else {
                    $nearDay = $wholeDay ? $near->toYmd() : $near->toYmdHms();
                    if (strcmp($day, $nearDay) > 0) {
                        $name = $jq;
                        $near = $solar;
                    }
                }
            }
        }
        if (null == $near) {
            return null;
        }
        return new JieQi($name, $near);
    }

    /**
     * 获取下一节（可指定是否按整天计）
     *
     * @param bool $wholeDay 是否按天计（true 仅比较日期，false 比较精确时刻）
     * @return JieQi|null 节气
     */
    public function getNextJieByWholeDay(bool $wholeDay): ?JieQi
    {
        $conditions = [];
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE) / 2; $i < $j; $i++) {
            $conditions[] = self::$JIE_QI_IN_USE[$i * 2];
        }
        return $this->getNearJieQi(true, $conditions, $wholeDay);
    }

    /**
     * 获取下一节（顺推的第一个节）
     * @return JieQi|null 节气
     */
    public function getNextJie(): ?JieQi
    {
        return $this->getNextJieByWholeDay(false);
    }

    /**
     * 获取上一节（可指定是否按整天计）
     *
     * @param bool $wholeDay 是否按天计（true 仅比较日期，false 比较精确时刻）
     * @return JieQi|null 节气
     */
    public function getPrevJieByWholeDay(bool $wholeDay): ?JieQi
    {
        $conditions = [];
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE) / 2; $i < $j; $i++) {
            $conditions[] = self::$JIE_QI_IN_USE[$i * 2];
        }
        return $this->getNearJieQi(false, $conditions, $wholeDay);
    }

    /**
     * 获取上一节（逆推的第一个节）
     * @return JieQi|null 节气
     */
    public function getPrevJie(): ?JieQi
    {
        return $this->getPrevJieByWholeDay(false);
    }

    /**
     * 获取下一气令（可指定是否按整天计）
     *
     * @param bool $wholeDay 是否按天计（true 仅比较日期，false 比较精确时刻）
     * @return JieQi|null 节气
     */
    public function getNextQiByWholeDay(bool $wholeDay): ?JieQi
    {
        $conditions = [];
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE) / 2; $i < $j; $i++) {
            $conditions[] = self::$JIE_QI_IN_USE[$i * 2 + 1];
        }
        return $this->getNearJieQi(true, $conditions, $wholeDay);
    }

    /**
     * 获取下一气令（顺推的第一个气令）
     * @return JieQi|null 节气
     */
    public function getNextQi(): ?JieQi
    {
        return $this->getNextQiByWholeDay(false);
    }

    /**
     * 获取上一气令（可指定是否按整天计）
     *
     * @param bool $wholeDay 是否按天计（true 仅比较日期，false 比较精确时刻）
     * @return JieQi|null 节气
     */
    public function getPrevQiByWholeDay(bool $wholeDay): ?JieQi
    {
        $conditions = [];
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE) / 2; $i < $j; $i++) {
            $conditions[] = self::$JIE_QI_IN_USE[$i * 2 + 1];
        }
        return $this->getNearJieQi(false, $conditions, $wholeDay);
    }

    /**
     * 获取上一气令（逆推的第一个气令）
     * @return JieQi|null 节气
     */
    public function getPrevQi(): ?JieQi
    {
        return $this->getPrevQiByWholeDay(false);
    }

    /**
     * 获取下一节气（可指定是否按整天计）
     *
     * @param bool $wholeDay 是否按天计（true 仅比较日期，false 比较精确时刻）
     * @return JieQi|null 节气
     */
    public function getNextJieQiByWholeDay(bool $wholeDay): ?JieQi
    {
        return $this->getNearJieQi(true, null, $wholeDay);
    }

    /**
     * 获取下一节气（顺推的第一个节气）
     * @return JieQi|null 节气
     */
    public function getNextJieQi(): ?JieQi
    {
        return $this->getNextJieQiByWholeDay(false);
    }

    /**
     * 获取上一节气（可指定是否按整天计）
     *
     * @param bool $wholeDay 是否按天计（true 仅比较日期，false 比较精确时刻）
     * @return JieQi|null 节气
     */
    public function getPrevJieQiByWholeDay(bool $wholeDay): ?JieQi
    {
        return $this->getNearJieQi(false, null, $wholeDay);
    }

    /**
     * 获取上一节气（逆推的第一个节气）
     * @return JieQi|null 节气
     */
    public function getPrevJieQi(): ?JieQi
    {
        return $this->getPrevJieQiByWholeDay(false);
    }

    /**
     * 获取节气名称，如果无节气，返回空字符串
     * @return string 节气名称
     */
    public function getJieQi(): string
    {
        foreach ($this->jieQi as $key => $d) {
            if ($d->getYear() === $this->solar->getYear() && $d->getMonth() === $this->solar->getMonth() && $d->getDay() === $this->solar->getDay()) {
                return $this->convertJieQi($key);
            }
        }
        return '';
    }

    /**
     * 获取当天节气对象，如果无节气，返回null
     * @return JieQi|null 节气对象
     */
    public function getCurrentJieQi(): ?JieQi
    {
        foreach ($this->jieQi as $key => $d) {
            if ($d->getYear() === $this->solar->getYear() && $d->getMonth() === $this->solar->getMonth() && $d->getDay() === $this->solar->getDay()) {
                return new JieQi($key, $d);
            }
        }
        return null;
    }

    /**
     * 获取当天节令对象，如果无节令，返回null
     * @return JieQi|null 节气对象
     */
    public function getCurrentJie(): ?JieQi
    {
        for ($i = 0, $j = count(self::$JIE_QI_IN_USE); $i < $j; $i += 2) {
            $key = self::$JIE_QI_IN_USE[$i];
            $d = $this->jieQi[$key];
            if ($d->getYear() === $this->solar->getYear() && $d->getMonth() === $this->solar->getMonth() && $d->getDay() === $this->solar->getDay()) {
                return new JieQi($key, $d);
            }
        }
        return null;
    }

    /**
     * 获取当天气令对象，如果无气令，返回null
     * @return JieQi|null 节气对象
     */
    public function getCurrentQi(): ?JieQi
    {
        for ($i = 1, $j = count(self::$JIE_QI_IN_USE); $i < $j; $i += 2) {
            $key = self::$JIE_QI_IN_USE[$i];
            $d = $this->jieQi[$key];
            if ($d->getYear() === $this->solar->getYear() && $d->getMonth() === $this->solar->getMonth() && $d->getDay() === $this->solar->getDay()) {
                return new JieQi($key, $d);
            }
        }
        return null;
    }

    /**
     * 获取时天干下标（0–9）
     *
     * @return int 时天干下标
     */
    public function getTimeGanIndex(): int
    {
        return $this->timeGanIndex;
    }

    /**
     * 获取时地支下标（0–11）
     *
     * @return int 时地支下标
     */
    public function getTimeZhiIndex(): int
    {
        return $this->timeZhiIndex;
    }

    /**
     * 获取日天干下标（0–9）
     *
     * @return int 日天干下标
     */
    public function getDayGanIndex(): int
    {
        return $this->dayGanIndex;
    }

    /**
     * 获取日地支下标（0–11）
     *
     * @return int 日地支下标
     */
    public function getDayZhiIndex(): int
    {
        return $this->dayZhiIndex;
    }

    /**
     * 获取月天干下标（以节交接当天起算，0–9）
     *
     * @return int 月天干下标
     */
    public function getMonthGanIndex(): int
    {
        return $this->monthGanIndex;
    }

    /**
     * 获取月地支下标（以节交接当天起算，0–11）
     *
     * @return int 月地支下标
     */
    public function getMonthZhiIndex(): int
    {
        return $this->monthZhiIndex;
    }

    /**
     * 获取年天干下标（以正月初一为起点，0–9）
     *
     * @return int 年天干下标
     */
    public function getYearGanIndex(): int
    {
        return $this->yearGanIndex;
    }

    /**
     * 获取年地支下标（以正月初一为起点，0–11）
     *
     * @return int 年地支下标
     */
    public function getYearZhiIndex(): int
    {
        return $this->yearZhiIndex;
    }

    /**
     * 获取年天干下标（以立春当天为起点，0–9）
     *
     * @return int 年天干下标
     */
    public function getYearGanIndexByLiChun(): int
    {
        return $this->yearGanIndexByLiChun;
    }

    /**
     * 获取年地支下标（以立春当天为起点，0–11）
     *
     * @return int 年地支下标
     */
    public function getYearZhiIndexByLiChun(): int
    {
        return $this->yearZhiIndexByLiChun;
    }

    /**
     * 获取日天干下标（八字流派1，晚子时日柱算明天，0–9）
     *
     * @return int 日天干下标
     */
    public function getDayGanIndexExact(): int
    {
        return $this->dayGanIndexExact;
    }

    /**
     * 获取日天干下标（八字流派2，晚子时日柱算当天，0–9）
     *
     * @return int 日天干下标
     */
    public function getDayGanIndexExact2(): int
    {
        return $this->dayGanIndexExact2;
    }

    /**
     * 获取日地支下标（八字流派1，晚子时日柱算明天，0–11）
     *
     * @return int 日地支下标
     */
    public function getDayZhiIndexExact(): int
    {
        return $this->dayZhiIndexExact;
    }

    /**
     * 获取日地支下标（八字流派2，晚子时日柱算当天，0–11）
     *
     * @return int 日地支下标
     */
    public function getDayZhiIndexExact2(): int
    {
        return $this->dayZhiIndexExact2;
    }

    /**
     * 获取月天干下标（以节交接时刻起算，0–9）
     *
     * @return int 月天干下标
     */
    public function getMonthGanIndexExact(): int
    {
        return $this->monthGanIndexExact;
    }

    /**
     * 获取月地支下标（以节交接时刻起算，0–11）
     *
     * @return int 月地支下标
     */
    public function getMonthZhiIndexExact(): int
    {
        return $this->monthZhiIndexExact;
    }

    /**
     * 获取年天干下标（以立春交接时刻为起点，0–9）
     *
     * @return int 年天干下标
     */
    public function getYearGanIndexExact(): int
    {
        return $this->yearGanIndexExact;
    }

    /**
     * 获取年地支下标（以立春交接时刻为起点，0–11）
     *
     * @return int 年地支下标
     */
    public function getYearZhiIndexExact(): int
    {
        return $this->yearZhiIndexExact;
    }

    /**
     * 获取八字对象（懒加载）
     *
     * @return EightChar 八字
     */
    public function getEightChar(): EightChar
    {
        if (null == $this->eightChar) {
            $this->eightChar = EightChar::fromLunar($this);
        }
        return $this->eightChar;
    }

    /**
     * 获取往后推几天的农历日期，如果要往前推，则天数用负数
     * @param int $days 天数
     * @return Lunar 农历日期
     */
    public function next(int $days): self
    {
        return $this->solar->next($days)->getLunar();
    }

    /**
     * @return string
     */
    public function toFullString(): string
    {
        $s = '';
        $s .= $this;
        $s .= ' ';
        $s .= $this->getYearInGanZhi();
        $s .= '(';
        $s .= $this->getYearShengXiao();
        $s .= ')年 ';
        $s .= $this->getMonthInGanZhi();
        $s .= '(';
        $s .= $this->getMonthShengXiao();
        $s .= ')月 ';
        $s .= $this->getDayInGanZhi();
        $s .= '(';
        $s .= $this->getDayShengXiao();
        $s .= ')日 ';
        $s .= $this->getTimeZhi();
        $s .= '(';
        $s .= $this->getTimeShengXiao();
        $s .= ')时 纳音[';
        $s .= $this->getYearNaYin();
        $s .= ' ';
        $s .= $this->getMonthNaYin();
        $s .= ' ';
        $s .= $this->getDayNaYin();
        $s .= ' ';
        $s .= $this->getTimeNaYin();
        $s .= '] 星期';
        $s .= $this->getWeekInChinese();
        foreach ($this->getFestivals() as $f) {
            $s .= ' (' . $f . ')';
        }
        foreach ($this->getOtherFestivals() as $f) {
            $s .= ' (' . $f . ')';
        }
        $jq = $this->getJieQi();
        if (strlen($jq) > 0) {
            $s .= ' (' . $jq . ')';
        }
        $s .= ' ';
        $s .= $this->getGong();
        $s .= '方';
        $s .= $this->getShou();
        $s .= ' 星宿[';
        $s .= $this->getXiu();
        $s .= $this->getZheng();
        $s .= $this->getAnimal();
        $s .= '](';
        $s .= $this->getXiuLuck();
        $s .= ') 彭祖百忌[';
        $s .= $this->getPengZuGan();
        $s .= ' ';
        $s .= $this->getPengZuZhi();
        $s .= '] 喜神方位[';
        $s .= $this->getDayPositionXi();
        $s .= '](';
        $s .= $this->getDayPositionXiDesc();
        $s .= ') 阳贵神方位[';
        $s .= $this->getDayPositionYangGui();
        $s .= '](';
        $s .= $this->getDayPositionYangGuiDesc();
        $s .= ') 阴贵神方位[';
        $s .= $this->getDayPositionYinGui();
        $s .= '](';
        $s .= $this->getDayPositionYinGuiDesc();
        $s .= ') 福神方位[';
        $s .= $this->getDayPositionFu();
        $s .= '](';
        $s .= $this->getDayPositionFuDesc();
        $s .= ') 财神方位[';
        $s .= $this->getDayPositionCai();
        $s .= '](';
        $s .= $this->getDayPositionCaiDesc();
        $s .= ') 冲[';
        $s .= $this->getChongDesc();
        $s .= '] 煞[';
        $s .= $this->getSha();
        $s .= ']';
        return $s;
    }

    /**
     * 获取农历字符串表示
     *
     * @return string 如二〇二三年正月初一
     */
    public function toString(): string
    {
        return $this->getYearInChinese() . '年' . $this->getMonthInChinese() . '月' . $this->getDayInChinese();
    }

    /**
     * 魔术方法：转为字符串
     *
     * @return string 农历字符串
     */
    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * 获取年所在旬（以正月初一作为新年的开始）
     * @return string 旬
     */
    public function getYearXun(): string
    {
        return LunarUtil::getXun($this->getYearInGanZhi());
    }

    /**
     * 获取年所在旬（以立春当天作为新年的开始）
     * @return string 旬
     */
    public function getYearXunByLiChun(): string
    {
        return LunarUtil::getXun($this->getYearInGanZhiByLiChun());
    }

    /**
     * 获取年所在旬（以立春交接时刻作为新年的开始）
     * @return string 旬
     */
    public function getYearXunExact(): string
    {
        return LunarUtil::getXun($this->getYearInGanZhiExact());
    }

    /**
     * 获取值年空亡（以正月初一作为新年的开始）
     * @return string 空亡(旬空)
     */
    public function getYearXunKong(): string
    {
        return LunarUtil::getXunKong($this->getYearInGanZhi());
    }

    /**
     * 获取值年空亡（以立春当天作为新年的开始）
     * @return string 空亡(旬空)
     */
    public function getYearXunKongByLiChun(): string
    {
        return LunarUtil::getXunKong($this->getYearInGanZhiByLiChun());
    }

    /**
     * 获取值年空亡（以立春交接时刻作为新年的开始）
     * @return string 空亡(旬空)
     */
    public function getYearXunKongExact(): string
    {
        return LunarUtil::getXunKong($this->getYearInGanZhiExact());
    }

    /**
     * 获取月所在旬（以节交接当天起算）
     * @return string 旬
     */
    public function getMonthXun(): string
    {
        return LunarUtil::getXun($this->getMonthInGanZhi());
    }

    /**
     * 获取月所在旬（以节交接时刻起算）
     * @return string 旬
     */
    public function getMonthXunExact(): string
    {
        return LunarUtil::getXun($this->getMonthInGanZhiExact());
    }

    /**
     * 获取值月空亡（以节交接当天起算）
     * @return string 空亡(旬空)
     */
    public function getMonthXunKong(): string
    {
        return LunarUtil::getXunKong($this->getMonthInGanZhi());
    }

    /**
     * 获取值月空亡（以节交接时刻起算）
     * @return string 空亡(旬空)
     */
    public function getMonthXunKongExact(): string
    {
        return LunarUtil::getXunKong($this->getMonthInGanZhiExact());
    }

    /**
     * 获取日所在旬（以节交接当天起算）
     * @return string 旬
     */
    public function getDayXun(): string
    {
        return LunarUtil::getXun($this->getDayInGanZhi());
    }

    /**
     * 获取日所在旬（八字流派1，晚子时日柱算明天）
     * @return string 旬
     */
    public function getDayXunExact(): string
    {
        return LunarUtil::getXun($this->getDayInGanZhiExact());
    }

    /**
     * 获取日所在旬（八字流派2，晚子时日柱算当天）
     * @return string 旬
     */
    public function getDayXunExact2(): string
    {
        return LunarUtil::getXun($this->getDayInGanZhiExact2());
    }

    /**
     * 获取值日空亡
     * @return string 空亡(旬空)
     */
    public function getDayXunKong(): string
    {
        return LunarUtil::getXunKong($this->getDayInGanZhi());
    }

    /**
     * 获取值日空亡（八字流派1，晚子时日柱算明天）
     * @return string 空亡(旬空)
     */
    public function getDayXunKongExact(): string
    {
        return LunarUtil::getXunKong($this->getDayInGanZhiExact());
    }

    /**
     * 获取值日空亡（八字流派2，晚子时日柱算当天）
     * @return string 空亡(旬空)
     */
    public function getDayXunKongExact2(): string
    {
        return LunarUtil::getXunKong($this->getDayInGanZhiExact2());
    }

    /**
     * 获取时辰所在旬
     * @return string 旬
     */
    public function getTimeXun(): string
    {
        return LunarUtil::getXun($this->getTimeInGanZhi());
    }

    /**
     * 获取值时空亡
     * @return string 空亡(旬空)
     */
    public function getTimeXunKong(): string
    {
        return LunarUtil::getXunKong($this->getTimeInGanZhi());
    }

    /**
     * 获取数九（冬至起算，不在数九期间返回 null）
     *
     * @return ShuJiu|null 数九
     */
    public function getShuJiu(): ?ShuJiu
    {
        $current = Solar::fromYmd($this->solar->getYear(), $this->solar->getMonth(), $this->solar->getDay());
        $start = $this->jieQi['DONG_ZHI'];
        $start = Solar::fromYmd($start->getYear(), $start->getMonth(), $start->getDay());
        if ($current->isBefore($start)) {
            $start = $this->jieQi['冬至'];
            $start = Solar::fromYmd($start->getYear(), $start->getMonth(), $start->getDay());
        }
        $end = Solar::fromYmd($start->getYear(), $start->getMonth(), $start->getDay())->next(81);
        if ($current->isBefore($start) || (!$current->isBefore($end))) {
            return null;
        }
        $days = $current->subtract($start);
        return new ShuJiu(LunarUtil::$number[(int)($days / 9) + 1] . '九', $days % 9 + 1);
    }

    /**
     * 获取三伏（不在三伏期间返回 null）
     *
     * @return Fu|null 三伏
     */
    public function getFu(): ?Fu
    {
        $current = Solar::fromYmd($this->solar->getYear(), $this->solar->getMonth(), $this->solar->getDay());
        $xiaZhi = $this->jieQi['夏至'];
        $liQiu = $this->jieQi['立秋'];
        $start = Solar::fromYmd($xiaZhi->getYear(), $xiaZhi->getMonth(), $xiaZhi->getDay());
        $add = 6 - $xiaZhi->getLunar()->getDayGanIndex();
        if ($add < 0) {
            $add += 10;
        }
        $add += 20;
        $start = $start->next($add);
        if ($current->isBefore($start)) {
            return null;
        }
        $days = $current->subtract($start);
        if ($days < 10) {
            return new Fu('初伏', $days + 1);
        }
        $start = $start->next(10);
        $days = $current->subtract($start);
        if ($days < 10) {
            return new Fu('中伏', $days + 1);
        }
        $start = $start->next(10);
        $days = $current->subtract($start);
        $liQiuSolar = Solar::fromYmd($liQiu->getYear(), $liQiu->getMonth(), $liQiu->getDay());
        if ($liQiuSolar->isAfter($start)) {
            if ($days < 10) {
                return new Fu('中伏', $days + 11);
            }
            $start = $start->next(10);
            $days = $current->subtract($start);
        }
        if ($days < 10) {
            return new Fu('末伏', $days + 1);
        }
        return null;
    }

    /**
     * 获取六曜
     * @return string 六曜
     */
    public function getLiuYao(): string
    {
        return LunarUtil::$liu_yao[(abs($this->month) + $this->day - 2) % 6];
    }

    /**
     * 获取物候
     * @return string 物候
     */
    public function getWuHou(): string
    {
        $jieQi = $this->getPrevJieQiByWholeDay(true);
        $offset = 0;
        for ($i = 0, $j = count(self::$JIE_QI); $i < $j; $i++) {
            if (strcmp($jieQi->getName(), self::$JIE_QI[$i]) === 0) {
                $offset = $i;
                break;
            }
        }
        $index = (int)($this->solar->subtract($jieQi->getSolar()) / 5);
        if ($index > 2) {
            $index = 2;
        }
        return LunarUtil::$wu_hou[($offset * 3 + $index) % count(LunarUtil::$wu_hou)];
    }

    /**
     * 获取候（节气名 + 初候/二候/三候）
     *
     * @return string 候，如冬至 初候
     */
    public function getHou(): string
    {
        $jieQi = $this->getPrevJieQiByWholeDay(true);
        $max = count(LunarUtil::$hou) - 1;
        $offset = floor($this->solar->subtract($jieQi->getSolar()) / 5);
        if ($offset > $max) {
            $offset = $max;
        }
        return $jieQi->getName() . ' ' . LunarUtil::$hou[$offset];
    }

    /**
     * 获取日禄（互禄、进禄）
     *
     * @return string 日禄，如甲命互禄 寅命进禄
     */
    public function getDayLu(): string
    {
        $gan = LunarUtil::$lu[$this->getDayGan()];
        $zhi = null;
        if (!empty(LunarUtil::$lu[$this->getDayZhi()])) {
            $zhi = LunarUtil::$lu[$this->getDayZhi()];
        }
        $lu = $gan . '命互禄';
        if (null != $zhi) {
            $lu .= ' ' . $zhi . '命进禄';
        }
        return $lu;
    }

    /**
     * 获取时辰
     * @return LunarTime 时辰
     */
    public function getTime(): LunarTime
    {
        return LunarTime::fromYmdHms($this->year, $this->month, $this->day, $this->hour, $this->minute, $this->second);
    }

    /**
     * 获取时辰列表
     * @return LunarTime[] 时辰列表
     */
    public function getTimes(): array
    {
        $l = [];
        $l[] = LunarTime::fromYmdHms($this->year, $this->month, $this->day, 0, 0, 0);
        for ($i = 0; $i < 12; $i++) {
            $l[] = LunarTime::fromYmdHms($this->year, $this->month, $this->day, ($i + 1) * 2 - 1, 0, 0);
        }
        return $l;
    }

    /**
     * 获取佛历
     * @return Foto 佛历
     */
    public function getFoto(): Foto
    {
        return Foto::fromLunar($this);
    }

    /**
     * 获取道历
     * @return Tao 道历
     */
    public function getTao(): Tao
    {
        return Tao::fromLunar($this);
    }

}
