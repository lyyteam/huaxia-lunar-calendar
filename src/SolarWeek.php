<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\SolarUtil;
use DateTime;

/**
 * 公历周
 */
class SolarWeek
{
    /**
     * 年
     *
     * @var int
     */
    private int $year;

    /**
     * 月（1–12）
     *
     * @var int
     */
    private int $month;

    /**
     * 日
     *
     * @var int
     */
    private int $day;

    /**
     * 一周起始星期（1–6 为周一至周六，0 为周日）
     *
     * @var int
     */
    private int $start;

    /**
     * 构造公历周对象
     *
     * @param int|float|string $year 公历年
     * @param int|float|string $month 公历月
     * @param int|float|string $day 公历日
     * @param int $start 一周起始星期
     */
    public function __construct(int|float|string $year, int|float|string $month, int|float|string $day, int $start)
    {
        $this->year = (int) $year;
        $this->month = (int) $month;
        $this->day = (int) $day;
        $this->start = (int) $start;
    }

    /**
     * 通过指定年月日获取公历周
     *
     * @param int|float|string $year 公历年
     * @param int|float|string $month 公历月
     * @param int|float|string $day 公历日
     * @param int $start 一周起始星期
     * @return self
     */
    public static function fromYmd(int|float|string $year, int|float|string $month, int|float|string $day, int $start): self
    {
        return new SolarWeek($year, $month, $day, $start);
    }

    /**
     * 通过 DateTime 获取公历周
     *
     * @param DateTime $date 日期时间
     * @param int $start 一周起始星期
     * @return self
     */
    public static function fromDate(DateTime $date, int $start): self
    {
        $solar = Solar::fromDate($date);
        return new SolarWeek($solar->getYear(), $solar->getMonth(), $solar->getDay(), $start);
    }

    /**
     * 获取公历年
     *
     * @return int 年
     */
    public function getYear(): int
    {
        return $this->year;
    }

    /**
     * 获取公历月
     *
     * @return int 月
     */
    public function getMonth(): int
    {
        return $this->month;
    }

    /**
     * 获取公历日
     *
     * @return int 日
     */
    public function getDay(): int
    {
        return $this->day;
    }

    /**
     * 获取一周起始星期
     *
     * @return int 1–6 为周一至周六，0 为周日
     */
    public function getStart(): int
    {
        return $this->start;
    }

    /**
     * 获取当前日期在当月是第几周（从 1 起计）
     *
     * @return int 周序号
     */
    public function getIndex(): int
    {
        $offset = Solar::fromYmd($this->year, $this->month, 1)->getWeek() - $this->start;
        if ($offset < 0) {
            $offset += 7;
        }
        return (int) ceil(($this->day + $offset) / 7);
    }

    /**
     * 获取当前日期在当年是第几周（从 1 起计）
     *
     * @return int 周序号
     */
    public function getIndexInYear(): int
    {
        $offset = Solar::fromYmd($this->year, 1, 1)->getWeek() - $this->start;
        if ($offset < 0) {
            $offset += 7;
        }
        return (int) ceil((SolarUtil::getDaysInYear($this->year, $this->month, $this->day) + $offset) / 7);
    }

    /**
     * 周推移
     *
     * @param int $weeks 推移周数（负数为倒推）
     * @param bool $separateMonth 是否按月单独计算
     * @return self 目标公历周
     */
    public function next(int $weeks, bool $separateMonth): self
    {
        if (0 === $weeks) {
            return SolarWeek::fromYmd($this->year, $this->month, $this->day, $this->start);
        }
        $solar = Solar::fromYmd($this->year, $this->month, $this->day);
        if ($separateMonth) {
            $n = $weeks;
            $week = SolarWeek::fromYmd($solar->getYear(), $solar->getMonth(), $solar->getDay(), $this->start);
            $month = $this->month;
            $plus = $n > 0;
            while (0 !== $n) {
                $solar = $solar->next($plus ? 7 : -7);
                $week = SolarWeek::fromYmd($solar->getYear(), $solar->getMonth(), $solar->getDay(), $this->start);
                $weekMonth = $week->getMonth();
                if ($month !== $weekMonth) {
                    $index = $week->getIndex();
                    if ($plus) {
                        if (1 === $index) {
                            $firstDay = $week->getFirstDay();
                            $week = SolarWeek::fromYmd($firstDay->getYear(), $firstDay->getMonth(), $firstDay->getDay(), $this->start);
                            $weekMonth = $week->getMonth();
                        } else {
                            $solar = Solar::fromYmd($week->getYear(), $week->getMonth(), 1);
                            $week = SolarWeek::fromYmd($solar->getYear(), $solar->getMonth(), $solar->getDay(), $this->start);
                        }
                    } else {
                        if (SolarUtil::getWeeksOfMonth($week->getYear(), $week->getMonth(), $week->getStart()) === $index) {
                            $lastDay = $week->getFirstDay()->next(6);
                            $week = SolarWeek::fromYmd($lastDay->getYear(), $lastDay->getMonth(), $lastDay->getDay(), $this->start);
                            $weekMonth = $week->getMonth();
                        } else {
                            $solar = Solar::fromYmd($week->year, $week->month, SolarUtil::getDaysOfMonth($week->getYear(), $week->getMonth()));
                            $week = SolarWeek::fromYmd($solar->getYear(), $solar->getMonth(), $solar->getDay(), $this->start);
                        }
                    }
                    $month = $weekMonth;
                }
                $n -= $plus ? 1 : -1;
            }
            return $week;
        }
        $solar = $solar->next($weeks * 7);
        return SolarWeek::fromYmd($solar->getYear(), $solar->getMonth(), $solar->getDay(), $this->start);
    }

    /**
     * 获取本周第一天的公历日期（可能跨月）
     *
     * @return Solar 周一（或起始日）对应的公历
     */
    public function getFirstDay(): Solar
    {
        $solar = Solar::fromYmd($this->year, $this->month, $this->day);
        $prev = $solar->getWeek() - $this->start;
        if ($prev < 0) {
            $prev += 7;
        }
        return $solar->next(-$prev);
    }

    /**
     * 获取本周第一天的公历日期（仅限当月）
     *
     * @return Solar|null 当月内首日本周日期，无则 null
     */
    public function getFirstDayInMonth(): ?Solar
    {
        $days = $this->getDays();
        foreach ($days as $day) {
            if ($this->month === $day->getMonth()) {
                return $day;
            }
        }
        return null;
    }

    /**
     * 获取本周的公历日期列表（可能跨月，共 7 天）
     *
     * @return Solar[] 日期列表
     */
    public function getDays(): array
    {
        $firstDay = $this->getFirstDay();
        $l = [];
        if (null == $firstDay) {
            return $l;
        }
        $l[] = $firstDay;
        for ($i = 1; $i < 7; $i++) {
            $l[] = $firstDay->next($i);
        }
        return $l;
    }

    /**
     * 获取本周的公历日期列表（仅限当月）
     *
     * @return Solar[] 当月内的日期
     */
    public function getDaysInMonth(): array
    {
        $days = $this->getDays();
        $l = [];
        foreach ($days as $day) {
            if ($this->month !== $day->getMonth()) {
                continue;
            }
            $l[] = $day;
        }
        return $l;
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 如 2024.3.2
     */
    public function toString(): string
    {
        return $this->year . '.' . $this->month . '.' . $this->getIndex();
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 如 2024年3月第2周
     */
    public function toFullString(): string
    {
        return $this->year . '年' . $this->month . '月第' . $this->getIndex() . '周';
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
