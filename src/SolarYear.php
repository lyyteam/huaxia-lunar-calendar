<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use DateTime;

/**
 * 公历年
 */
class SolarYear
{
    /**
     * 年
     *
     * @var int
     */
    private int $year;

    /**
     * 一年的月数
     *
     * @var int
     */
    public static int $MONTH_COUNT = 12;

    /**
     * 构造公历年对象
     *
     * @param int|float|string $year 公历年
     */
    public function __construct(int|float|string $year)
    {
        $this->year = (int) $year;
    }

    /**
     * 通过指定年获取公历年
     *
     * @param int|float|string $year 公历年
     * @return self
     */
    public static function fromYear(int|float|string $year): self
    {
        return new SolarYear($year);
    }

    /**
     * 通过 DateTime 获取公历年
     *
     * @param DateTime $date 日期时间
     * @return self
     */
    public static function fromDate(DateTime $date): self
    {
        return new SolarYear(Solar::fromDate($date)->getYear());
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
     * 获取本年的月份列表
     *
     * @return SolarMonth[] 12 个月
     */
    public function getMonths(): array
    {
        $l = [];
        $month = SolarMonth::fromYm($this->year, 1);
        $l[] = $month;
        for ($i = 1; $i < SolarYear::$MONTH_COUNT; $i++) {
            $l[] = $month->next($i);
        }
        return $l;
    }

    /**
     * 年推移
     *
     * @param int $years 推移年数（负数为倒推）
     * @return self 目标公历年
     */
    public function next(int $years): self
    {
        return new SolarYear($this->year + $years);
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
