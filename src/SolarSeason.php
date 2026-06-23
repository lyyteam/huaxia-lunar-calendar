<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use DateTime;

/**
 * 公历季度
 */
class SolarSeason
{
    /**
     * 年
     *
     * @var int
     */
    private int $year;

    /**
     * 月（1–12，用于定位所属季度）
     *
     * @var int
     */
    private int $month;

    /**
     * 一个季度的月数
     *
     * @var int
     */
    public static int $month_count = 3;

    /**
     * 构造公历季度对象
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
     * 通过指定年月获取公历季度
     *
     * @param int|float|string $year 公历年
     * @param int|float|string $month 公历月（1–12）
     * @return self
     */
    public static function fromYm(int|float|string $year, int|float|string $month): self
    {
        return new SolarSeason($year, $month);
    }

    /**
     * 通过 DateTime 获取公历季度
     *
     * @param DateTime $date 日期时间
     * @return self
     */
    public static function fromDate(DateTime $date): self
    {
        $solar = Solar::fromDate($date);
        return new SolarSeason($solar->getYear(), $solar->getMonth());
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
     * 获取当前是第几季度（从 1 起计）
     *
     * @return int 季度序号（1–4）
     */
    public function getIndex(): int
    {
        return (int) ceil($this->month / SolarSeason::$month_count);
    }

    /**
     * 获取本季度的月份列表
     *
     * @return SolarMonth[] 3 个月
     */
    public function getMonths(): array
    {
        $l = [];
        $index = $this->getIndex() - 1;
        for ($i = 0; $i < self::$month_count; $i++) {
            $l[] = new SolarMonth($this->year, self::$month_count * $index + $i + 1);
        }
        return $l;
    }

    /**
     * 季度推移
     *
     * @param int $seasons 推移季度数（负数为倒推）
     * @return self 目标公历季度
     */
    public function next(int $seasons): self
    {
        $month = SolarMonth::fromYm($this->year, $this->month);
        $month = $month->next(self::$month_count * $seasons);
        return new SolarSeason($month->getYear(), $month->getMonth());
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 如 2024.1
     */
    public function toString(): string
    {
        return $this->year . '.' . $this->getIndex();
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 如 2024年1季度
     */
    public function toFullString(): string
    {
        return $this->year . '年' . $this->getIndex() . '季度';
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
