<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 运（起运）
 *
 * 根据八字与性别计算起运时间、顺逆及大运列表。
 */
class Yun
{
    /**
     * 性别（1 男，0 女）
     *
     * @var int
     */
    private int $gender;

    /**
     * 起运年数
     *
     * @var int
     */
    private int $start_year;

    /**
     * 起运月数
     *
     * @var int
     */
    private int $start_month;

    /**
     * 起运天数
     *
     * @var int
     */
    private int $start_day;

    /**
     * 起运小时数
     *
     * @var int
     */
    private int $start_hour;

    /**
     * 是否顺推
     *
     * @var bool
     */
    private bool $forward;

    /**
     * 农历日期
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 构造运对象
     *
     * @param EightChar $eight_char 八字
     * @param int $gender 性别（1 男，0 女）
     * @param int $sect 流派：1 按天数和时辰数（3 天 1 年）；2 按分钟数
     */
    public function __construct(EightChar $eight_char, int $gender, int $sect)
    {
        $this->lunar = $eight_char->getLunar();
        $this->gender = $gender;
        $yang = 0 == $this->lunar->getYearGanIndexExact() % 2;
        $man = 1 == $gender;
        $this->forward = ($yang && $man) || (!$yang && !$man);
        $this->computeStart($sect);
    }

    /**
     * 计算起运年月日时
     *
     * @param int $sect 流派编号
     */
    private function computeStart(int $sect): void
    {
        $prev = $this->lunar->getPrevJie();
        $next = $this->lunar->getNextJie();
        $current = $this->lunar->getSolar();
        $start = $this->forward ? $current : $prev->getSolar();
        $end = $this->forward ? $next->getSolar() : $current;

        $hour = 0;

        if (2 == $sect) {
            $minutes = $end->subtractMinute($start);
            $year = (int) ($minutes / 4320);
            $minutes -= $year * 4320;
            $month = (int) ($minutes / 360);
            $minutes -= $month * 360;
            $day = (int) ($minutes / 12);
            $minutes -= $day * 12;
            $hour = $minutes * 2;
        } else {
            $endTimeZhiIndex = ($end->getHour() == 23) ? 11 : LunarUtil::getTimeZhiIndex(substr($end->toYmdHms(), 11, 5));
            $startTimeZhiIndex = ($start->getHour() == 23) ? 11 : LunarUtil::getTimeZhiIndex(substr($start->toYmdHms(), 11, 5));
            $hourDiff = $endTimeZhiIndex - $startTimeZhiIndex;
            $dayDiff = $end->subtract($start);
            if ($hourDiff < 0) {
                $hourDiff += 12;
                $dayDiff--;
            }
            $monthDiff = (int) ($hourDiff * 10 / 30);
            $month = $dayDiff * 4 + $monthDiff;
            $day = $hourDiff * 10 - $monthDiff * 30;
            $year = (int) ($month / 12);
            $month = $month - $year * 12;
        }

        $this->start_year = $year;
        $this->start_month = $month;
        $this->start_day = $day;
        $this->start_hour = $hour;
    }

    /**
     * 获取性别
     *
     * @return int 1 男，0 女
     */
    public function getGender(): int
    {
        return $this->gender;
    }

    /**
     * 获取起运年数
     *
     * @return int 年数
     */
    public function getStartYear(): int
    {
        return $this->start_year;
    }

    /**
     * 获取起运月数
     *
     * @return int 月数
     */
    public function getStartMonth(): int
    {
        return $this->start_month;
    }

    /**
     * 获取起运天数
     *
     * @return int 天数
     */
    public function getStartDay(): int
    {
        return $this->start_day;
    }

    /**
     * 获取起运小时数
     *
     * @return int 小时数
     */
    public function getStartHour(): int
    {
        return $this->start_hour;
    }

    /**
     * 是否顺推
     *
     * @return bool 顺推为 true
     */
    public function isForward(): bool
    {
        return $this->forward;
    }

    /**
     * 获取农历日期
     *
     * @return Lunar 农历
     */
    public function getLunar(): Lunar
    {
        return $this->lunar;
    }

    /**
     * 获取起运的公历日期
     *
     * @return Solar 起运时刻
     */
    public function getStartSolar(): Solar
    {
        $solar = $this->lunar->getSolar();
        $solar = $solar->nextYear($this->start_year);
        $solar = $solar->nextMonth($this->start_month);
        $solar = $solar->next($this->start_day);
        return $solar->nextHour($this->start_hour);
    }

    /**
     * 获取 10 轮大运
     *
     * @return DaYun[] 大运列表
     */
    public function getDaYun(): array
    {
        return $this->getDaYunBy(10);
    }

    /**
     * 获取指定轮数的大运
     *
     * @param int $n 轮数
     * @return DaYun[] 大运列表
     */
    public function getDaYunBy(int $n): array
    {
        $l = [];
        for ($i = 0; $i < $n; $i++) {
            $l[] = new DaYun($this, $i);
        }
        return $l;
    }
}
