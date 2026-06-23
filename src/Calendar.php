<?php
declare(strict_types=1);

/**
 * @package Lyyteam\HuaxiaLunar
 */
namespace Lyyteam\HuaxiaLunar;

use DateTime;
use DateTimeZone;
use Exception;
use RuntimeException;

/**
 * 华夏日历库统一入口类
 *
 * 封装公历、农历对象的快捷创建方法，是应用层调用本库的首选入口。
 * 本类不可实例化，所有 API 均为静态方法。
 */
final class Calendar
{
    /**
     * 禁止实例化，仅通过静态方法调用
     */
    private function __construct()
    {
    }

    /**
     * 根据公历年月日时分秒创建公历（阳历）对象
     *
     * @param int|float|string $year 公历年份
     * @param int|float|string $month 公历月份（1–12）
     * @param int|float|string $day 公历日（1–31）
     * @param int|float|string $hour 小时（0–23），默认 0
     * @param int|float|string $minute 分钟（0–59），默认 0
     * @param int|float|string $second 秒（0–59），默认 0
     * @return Solar 公历日期对象
     */
    public static function solar(
        int|float|string $year,
        int|float|string $month,
        int|float|string $day,
        int|float|string $hour = 0,
        int|float|string $minute = 0,
        int|float|string $second = 0
    ): Solar {
        return Solar::fromYmdHms($year, $month, $day, $hour, $minute, $second);
    }

    /**
     * 根据农历年月日时分秒创建农历（阴历）对象
     *
     * @param int|float|string $year 农历年份
     * @param int|float|string $month 农历月份（闰月用负数，如闰二月为 -2）
     * @param int|float|string $day 农历日（1–30）
     * @param int|float|string $hour 对应公历小时，默认 0
     * @param int|float|string $minute 对应公历分钟，默认 0
     * @param int|float|string $second 对应公历秒，默认 0
     * @return Lunar 农历日期对象
     */
    public static function lunar(
        int|float|string $year,
        int|float|string $month,
        int|float|string $day,
        int|float|string $hour = 0,
        int|float|string $minute = 0,
        int|float|string $second = 0
    ): Lunar {
        return Lunar::fromYmdHms($year, $month, $day, $hour, $minute, $second);
    }

    /**
     * 获取当前时刻（Asia/Shanghai 时区）对应的农历对象
     *
     * @return Lunar 当前农历日期对象
     * @throws RuntimeException 系统无法构造当前时刻时
     */
    public static function today(): Lunar
    {
        return Lunar::fromDate(self::shanghaiNow());
    }

    /**
     * 根据 PHP DateTime 对象创建农历对象
     *
     * 传入的 DateTime 其时区与时刻将原样用于公历→农历换算。
     *
     * @param DateTime $dateTime 公历日期时间对象
     * @return Lunar 对应的农历日期对象
     */
    public static function fromDateTime(DateTime $dateTime): Lunar
    {
        return Lunar::fromDate($dateTime);
    }

    /**
     * 获取 Asia/Shanghai 时区的当前时刻
     *
     * @return DateTime 上海时区当前时间
     * @throws RuntimeException 系统无法构造当前时刻时
     */
    private static function shanghaiNow(): DateTime
    {
        try {
            return new DateTime('now', new DateTimeZone('Asia/Shanghai'));
        } catch (Exception $e) {
            throw new RuntimeException('Unable to construct current datetime in Asia/Shanghai', 0, $e);
        }
    }
}
