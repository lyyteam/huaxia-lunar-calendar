<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar\Util;

use DateTime;
use DateTimeZone;
use Exception;
use Lyyteam\HuaxiaLunar\Solar;
use RuntimeException;

/**
 * 真太阳时修正工具
 *
 * 综合地方经度差、均时差（equation of time）及中国历史夏令时，将钟表时间换算为真太阳时。
 */
class TrueSolarUtil
{
    /**
     * 北京时间（东八区）标准经度（度）
     */
    public const STANDARD_LONGITUDE = 120.0;

    /**
     * 1986–1991 年中国夏令时区间（Asia/Shanghai，钟表拨快 1 小时）
     *
     * 每项为 [开始时刻, 结束时刻)，格式 Y-m-d H:i:s。
     *
     * @var list<array{0: string, 1: string}>
     */
    private const CHINA_DST_RANGES = [
        ['1986-05-04 02:00:00', '1986-09-14 02:00:00'],
        ['1987-04-12 02:00:00', '1987-09-13 02:00:00'],
        ['1988-04-10 02:00:00', '1988-09-11 02:00:00'],
        ['1989-04-16 02:00:00', '1989-09-17 02:00:00'],
        ['1990-04-15 02:00:00', '1990-09-16 02:00:00'],
        ['1991-04-14 02:00:00', '1991-09-15 02:00:00'],
    ];

    /**
     * 计算真太阳时修正量（分钟）
     *
     * 修正量 = 经度差修正 + 均时差 + 夏令时回拨（若在夏令时区间内则为 -60 分钟）。
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param float $longitude 观测地经度（度，东经为正）
     * @param bool $applyEquation 是否计入均时差
     * @param bool $applyDst 是否按中国夏令时规则回拨
     * @param int $hour 钟表时（0–23）
     * @param int $minute 钟表分（0–59）
     * @return array{
     *     longitudeMinutes: float,
     *     equationMinutes: float,
     *     equationMethod: string,
     *     dstMinutes: float,
     *     totalMinutes: float
     * }
     * @throws RuntimeException 日期时间参数非法时
     */
    public static function correctionMinutes(
        int $year,
        int $month,
        int $day,
        float $longitude = self::STANDARD_LONGITUDE,
        bool $applyEquation = true,
        bool $applyDst = true,
        int $hour = 12,
        int $minute = 0
    ): array {
        $longitudeMinutes = ($longitude - self::STANDARD_LONGITUDE) * 4;
        $equationMinutes = $applyEquation
            ? self::equationOfTimeMinutes($year, $month, $day, $hour, $minute)
            : 0.0;
        $dstMinutes = ($applyDst && self::isChinaDst($year, $month, $day, $hour, $minute)) ? -60.0 : 0.0;

        return [
            'longitudeMinutes' => $longitudeMinutes,
            'equationMinutes'  => round($equationMinutes, 2),
            'equationMethod'   => 'shouxing',
            'dstMinutes'       => $dstMinutes,
            'totalMinutes'     => round($longitudeMinutes + $equationMinutes + $dstMinutes, 2),
        ];
    }

    /**
     * 均时差（分钟），默认采用寿星天文历太阳黄经算法
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 时刻小时（0–23）
     * @param int $minute 时刻分钟（0–59）
     * @return float 均时差（分钟，真太阳时 − 平太阳时）
     */
    public static function equationOfTimeMinutes(
        int $year,
        int $month,
        int $day,
        int $hour = 12,
        int $minute = 0
    ): float {
        return self::equationOfTimeMinutesShouXing($year, $month, $day, $hour, $minute);
    }

    /**
     * 寿星天文历均时差（与节气计算同源的太阳黄经算法）
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 时刻小时（0–23）
     * @param int $minute 时刻分钟（0–59）
     * @return float 均时差（分钟）
     */
    public static function equationOfTimeMinutesShouXing(
        int $year,
        int $month,
        int $day,
        int $hour = 12,
        int $minute = 0
    ): float {
        $solar = Solar::fromYmdHms($year, $month, $day, $hour, $minute, 0);
        $t = ($solar->getJulianDay() - Solar::$J2000) / 36525.0;
        $lambda = ShouXingUtil::saLon($t, 10);
        $l0 = self::norm360(280.4664567 + 36000.76983 * $t);
        $eps = 23.439291 - 0.0130042 * $t;
        $alpha = atan2(cos(deg2rad($eps)) * sin($lambda), cos($lambda));
        $alphaDeg = rad2deg($alpha);
        if ($alphaDeg < 0) {
            $alphaDeg += 360.0;
        }
        $eotDeg = $l0 - $alphaDeg;
        if ($eotDeg > 180) {
            $eotDeg -= 360;
        }
        if ($eotDeg < -180) {
            $eotDeg += 360;
        }

        return 4.0 * $eotDeg;
    }

    /**
     * Meeus 天文算法均时差（独立实现，供交叉验证）
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 时刻小时（0–23）
     * @param int $minute 时刻分钟（0–59）
     * @return float 均时差（分钟）
     */
    public static function equationOfTimeMinutesMeeus(
        int $year,
        int $month,
        int $day,
        int $hour = 12,
        int $minute = 0
    ): float {
        $jd = self::toJulianDay($year, $month, $day, $hour, $minute);
        $t = ($jd - 2451545.0) / 36525.0;

        $l0 = self::norm360(280.4664567 + 36000.76983 * $t);
        $m = self::norm360(357.5291092 + 35999.0502909 * $t);
        $mr = deg2rad($m);
        $c = (1.914602 - 0.004817 * $t - 0.000014 * $t * $t) * sin($mr)
            + (0.019993 - 0.000101 * $t) * sin(2 * $mr)
            + 0.000289 * sin(3 * $mr);
        $sunLong = $l0 + $c;
        $omega = 125.04 - 1934.136 * $t;
        $lambda = $sunLong - 0.00569 - 0.00478 * sin(deg2rad($omega));
        $epsilon0 = 23.439291 - 0.0130042 * $t;
        $epsilon = $epsilon0 + 0.00256 * cos(deg2rad($omega));
        $lambdaRad = deg2rad($lambda);
        $epsilonRad = deg2rad($epsilon);
        $alpha = rad2deg(atan2(cos($epsilonRad) * sin($lambdaRad), cos($lambdaRad)));
        $alpha = self::norm360($alpha);

        return 4.0 * ($l0 - 0.0057183 - $alpha);
    }

    /**
     * NOAA 近似均时差公式（保留供对照）
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @return float 均时差近似值（分钟）
     */
    public static function equationOfTimeMinutesApprox(int $year, int $month, int $day): float
    {
        $dayOfYear = self::dayOfYear($year, $month, $day);
        $b = 2 * M_PI * ($dayOfYear - 81) / 364.0;

        return 9.87 * sin(2 * $b) - 7.53 * cos($b) - 1.5 * sin($b);
    }

    /**
     * 判断指定钟表时刻是否处于中国夏令时区间（1986–1991）
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 钟表时（0–23）
     * @param int $minute 钟表分（0–59）
     * @return bool 在夏令时区间内返回 true
     * @throws RuntimeException 日期时间参数非法时
     */
    public static function isChinaDst(int $year, int $month, int $day, int $hour = 12, int $minute = 0): bool
    {
        $clock = self::createShanghaiDateTimeFromYmdHm($year, $month, $day, $hour, $minute);

        foreach (self::CHINA_DST_RANGES as [$start, $end]) {
            $from = self::createShanghaiDateTime($start);
            $to = self::createShanghaiDateTime($end);
            if ($clock >= $from && $clock < $to) {
                return true;
            }
        }

        return false;
    }

    /**
     * 将钟表时间换算为真太阳时（Asia/Shanghai 时区）
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 钟表时（0–23）
     * @param int $minute 钟表分（0–59）
     * @param float $longitude 观测地经度（度，东经为正）
     * @param bool $applyEquation 是否计入均时差
     * @param bool $applyDst 是否按中国夏令时规则回拨
     * @return DateTime 修正后的真太阳时刻
     * @throws RuntimeException 日期时间参数非法时
     */
    public static function toTrueSolarDateTime(
        int $year,
        int $month,
        int $day,
        int $hour,
        int $minute,
        float $longitude = self::STANDARD_LONGITUDE,
        bool $applyEquation = true,
        bool $applyDst = true
    ): DateTime {
        $correction = self::correctionMinutes(
            $year,
            $month,
            $day,
            $longitude,
            $applyEquation,
            $applyDst,
            $hour,
            $minute
        );
        $offset = (int) round($correction['totalMinutes']);

        $dt = self::createShanghaiDateTimeFromYmdHm($year, $month, $day, $hour, $minute);
        if ($offset !== 0) {
            $dt->modify(($offset >= 0 ? '+' : '') . $offset . ' minutes');
        }

        return $dt;
    }

    /**
     * 由公历年月日时分构造 Asia/Shanghai 时区的 DateTime
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 时（0–23）
     * @param int $minute 分（0–59）
     * @return DateTime
     * @throws RuntimeException 日期时间参数非法时
     */
    private static function createShanghaiDateTimeFromYmdHm(
        int $year,
        int $month,
        int $day,
        int $hour,
        int $minute
    ): DateTime {
        return self::createShanghaiDateTime(
            sprintf('%04d-%02d-%02d %02d:%02d:00', $year, $month, $day, $hour, $minute)
        );
    }

    /**
     * 解析日期时间字符串为 Asia/Shanghai 时区的 DateTime
     *
     * @param string $datetime 日期时间，格式 Y-m-d H:i:s
     * @return DateTime
     * @throws RuntimeException 字符串无法解析为合法日期时间时
     */
    private static function createShanghaiDateTime(string $datetime): DateTime
    {
        try {
            return new DateTime($datetime, new DateTimeZone('Asia/Shanghai'));
        } catch (Exception $e) {
            throw new RuntimeException('Invalid datetime: ' . $datetime, 0, $e);
        }
    }

    /**
     * 公历时刻转儒略日（含时分的小数部分）
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @param int $hour 时（0–23）
     * @param int $minute 分（0–59）
     * @return float 儒略日
     */
    private static function toJulianDay(int $year, int $month, int $day, int $hour, int $minute): float
    {
        $y = $year;
        $m = $month;
        $d = $day + (($minute / 60.0) + $hour) / 24.0;
        $n = 0;
        $g = false;
        if ($y * 372 + $m * 31 + (int) $d >= 588829) {
            $g = true;
        }
        if ($m <= 2) {
            $m += 12;
            $y--;
        }
        if ($g) {
            $n = (int) ($y / 100);
            $n = 2 - $n + (int) ($n / 4);
        }

        return (int) (365.25 * ($y + 4716)) + (int) (30.6001 * ($m + 1)) + $d + $n - 1524.5;
    }

    /**
     * 将角度归化到 [0, 360) 区间
     *
     * @param float $deg 角度（度）
     * @return float 归化后的角度（度）
     */
    private static function norm360(float $deg): float
    {
        $deg = fmod($deg, 360.0);
        if ($deg < 0) {
            $deg += 360.0;
        }

        return $deg;
    }

    /**
     * 计算公历日期在当年是第几天
     *
     * @param int $year 公历年份
     * @param int $month 公历月份（1–12）
     * @param int $day 公历日（1–31）
     * @return int 年内序数（从 1 起计）
     */
    private static function dayOfYear(int $year, int $month, int $day): int
    {
        $daysInMonth = [0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        if ($year % 400 === 0 || ($year % 4 === 0 && $year % 100 !== 0)) {
            $daysInMonth[2] = 29;
        }
        $n = $day;
        for ($i = 1; $i < $month; $i++) {
            $n += $daysInMonth[$i];
        }

        return $n;
    }
}
