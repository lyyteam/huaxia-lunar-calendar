<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use DateTime;

/**
 * 公历半年
 */
class SolarHalfYear
{
    /**
     * 年
     *
     * @var int
     */
    private int $year;

    /**
     * 月（1–12，用于定位所属半年）
     *
     * @var int
     */
    private int $month;

    /**
     * 一个半年的月数
     *
     * @var int
     */
    public static int $month_count = 6;

    /**
     * 构造公历半年对象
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
     * 通过指定年月获取公历半年
     *
     * @param int|float|string $year 公历年
     * @param int|float|string $month 公历月（1–12）
     * @return self
     */
    public static function fromYm(int|float|string $year, int|float|string $month): self
    {
        return new SolarHalfYear($year, $month);
    }

    /**
     * 通过 DateTime 获取公历半年
     *
     * @param DateTime $date 日期时间
     * @return self
     */
    public static function fromDate(DateTime $date): self
    {
        $solar = Solar::fromDate($date);
        return new SolarHalfYear($solar->getYear(), $solar->getMonth());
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
     * 获取当前是第几半年（从 1 起计，1 为上半年）
     *
     * @return int 半年序号（1 或 2）
     */
    public function getIndex(): int
    {
        return (int) ceil($this->month / SolarHalfYear::$month_count);
    }

    /**
     * 获取本半年的月份列表
     *
     * @return SolarMonth[] 6 个月
     */
    public function getMonths(): array
    {
        $l = [];
        $index = $this->getIndex() - 1;
        for ($i = 0; $i < SolarHalfYear::$month_count; $i++) {
            $l[] = new SolarMonth($this->year, SolarHalfYear::$month_count * $index + $i + 1);
        }
        return $l;
    }

    /**
     * 半年推移
     *
     * @param int $halfYears 推移半年数（负数为倒推）
     * @return self 目标公历半年
     */
    public function next(int $halfYears): self
    {
        $month = SolarMonth::fromYm($this->year, $this->month)->next(self::$month_count * $halfYears);
        return new SolarHalfYear($month->getYear(), $month->getMonth());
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
     * @return string 如 2024年上半年
     */
    public function toFullString(): string
    {
        return $this->year . '年' . (1 === $this->getIndex() ? '上' : '下') . '半年';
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
