<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\SolarUtil;
use DateTime;

/**
 * 公历月
 */
class SolarMonth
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
     * 构造公历月对象
     *
     * @param int|float|string $year 公历年
     * @param int|float|string $month 公历月（1–12）
     */
    public function __construct(int|float|string $year, int|float|string $month)
    {
        $this->year = (int) $year;
        $this->month = (int) $month;
    }

    /**
     * 通过指定年月获取公历月
     *
     * @param int|float|string $year 公历年
     * @param int|float|string $month 公历月（1–12）
     * @return self
     */
    public static function fromYm(int|float|string $year, int|float|string $month): self
    {
        return new SolarMonth($year, $month);
    }

    /**
     * 通过 DateTime 获取公历月
     *
     * @param DateTime $date 日期时间
     * @return self
     */
    public static function fromDate(DateTime $date): self
    {
        $solar = Solar::fromDate($date);
        return new SolarMonth($solar->getYear(), $solar->getMonth());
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
     * @return int 月（1–12）
     */
    public function getMonth(): int
    {
        return $this->month;
    }

    /**
     * 获取本月的公历日期列表
     *
     * @return Solar[] 当月全部日期
     */
    public function getDays(): array
    {
        $l = [];
        $d = Solar::fromYmd($this->year, $this->month, 1);
        $l[] = $d;
        $days = SolarUtil::getDaysOfMonth($this->year, $this->month);
        for ($i = 1; $i < $days; $i++) {
            $l[] = $d->next($i);
        }
        return $l;
    }

    /**
     * 获取本月的公历周列表
     *
     * @param int $start 一周起始星期（1–6 为周一至周六，0 为周日）
     * @return SolarWeek[] 周列表
     */
    public function getWeeks(int $start): array
    {
        $l = [];
        $week = SolarWeek::fromYmd($this->year, $this->month, 1, $start);
        while (true) {
            $l[] = $week;
            $week = $week->next(1, false);
            $firstDay = $week->getFirstDay();
            if ($firstDay->getYear() > $this->year || $firstDay->getMonth() > $this->month) {
                break;
            }
        }
        return $l;
    }

    /**
     * 获取往后推 n 个月的公历月（往前推则 n 为负数）
     *
     * @param int $months 月数偏移
     * @return self 目标公历月
     */
    public function next(int $months): self
    {
        $n = $months < 0 ? -1 : 1;
        $m = abs($months);
        $y = $this->year + (int) ($m / 12) * $n;
        $m = $this->month + $m % 12 * $n;
        if ($m > 12) {
            $m -= 12;
            $y++;
        } else if ($m < 1) {
            $m += 12;
            $y--;
        }
        return new SolarMonth($y, $m);
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 如 2024-3
     */
    public function toString(): string
    {
        return $this->year . '-' . $this->month;
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 如 2024年3月
     */
    public function toFullString(): string
    {
        return $this->year . '年' . $this->month . '月';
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
