<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 大运
 *
 * 表示八字推运中的一步大运，包含起止公历年份、起止虚岁、干支及下属流年/小运。
 * 序数 index 为 0 时表示起运前的童限（小运），1–10 为正式大运步数。
 */
class DaYun
{
    /**
     * 大运起始公历年份（含）
     *
     * @var int
     */
    private int $start_year;

    /**
     * 大运结束公历年份（含）
     *
     * @var int
     */
    private int $end_year;

    /**
     * 大运起始虚岁（含，出生当年为 1 岁）
     *
     * @var int
     */
    private int $start_age;

    /**
     * 大运结束虚岁（含）
     *
     * @var int
     */
    private int $end_age;

    /**
     * 大运序数（0 为童限，1–10 为第 N 步大运）
     *
     * @var int
     */
    private int $index;

    /**
     * 所属运对象（含顺逆、起运时刻等）
     *
     * @var Yun
     */
    private Yun $yun;

    /**
     * 出生农历对象（与运对象同源）
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 构造指定序数的大运
     *
     * index 为 0 时计算童限区间（出生年至起运年前一年）；
     * index ≥ 1 时每步大运跨度 10 年。
     *
     * @param Yun $yun 运对象
     * @param int $index 大运序数（0–10）
     */
    public function __construct(Yun $yun, int $index)
    {
        $this->yun = $yun;
        $this->lunar = $yun->getLunar();
        $this->index = $index;
        $birthYear = $this->lunar->getSolar()->getYear();
        $year = $yun->getStartSolar()->getYear();
        if ($index < 1) {
            $this->start_year = $birthYear;
            $this->start_age = 1;
            $this->end_year = $year - 1;
            $this->end_age = $year - $birthYear;
        } else {
            $add = ($index - 1) * 10;
            $this->start_year = $year + $add;
            $this->start_age = $this->start_year - $birthYear + 1;
            $this->end_year = $this->start_year + 9;
            $this->end_age = $this->start_age + 9;
        }
    }

    /**
     * 获取大运起始公历年份（含）
     *
     * @return int
     */
    public function getStartYear(): int
    {
        return $this->start_year;
    }

    /**
     * 获取大运结束公历年份（含）
     *
     * @return int
     */
    public function getEndYear(): int
    {
        return $this->end_year;
    }

    /**
     * 获取大运起始虚岁（含）
     *
     * @return int
     */
    public function getStartAge(): int
    {
        return $this->start_age;
    }

    /**
     * 获取大运结束虚岁（含）
     *
     * @return int
     */
    public function getEndAge(): int
    {
        return $this->end_age;
    }

    /**
     * 获取大运序数（0 为童限，1–10 为第 N 步大运）
     *
     * @return int
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 获取所属运对象
     *
     * @return Yun
     */
    public function getYun(): Yun
    {
        return $this->yun;
    }

    /**
     * 获取出生农历对象
     *
     * @return Lunar
     */
    public function getLunar(): Lunar
    {
        return $this->lunar;
    }

    /**
     * 获取大运干支
     *
     * 童限（index &lt; 1）无大运干支，返回空字符串。
     * 正式大运以月柱干支为基准，按顺逆推步。
     *
     * @return string 六十甲子干支，童限时为空字符串
     */
    public function getGanZhi(): string
    {
        if ($this->index < 1) {
            return '';
        }
        $offset = LunarUtil::getJiaZiIndex($this->lunar->getMonthInGanZhiExact());
        $offset += $this->yun->isForward() ? $this->index : -$this->index;
        $size = count(LunarUtil::$jia_zi);
        if ($offset >= $size) {
            $offset -= $size;
        }
        if ($offset < 0) {
            $offset += $size;
        }

        return LunarUtil::$jia_zi[$offset];
    }

    /**
     * 获取大运所在旬
     *
     * @return string 旬名（如「甲子旬」）
     */
    public function getXun(): string
    {
        return LunarUtil::getXun($this->getGanZhi());
    }

    /**
     * 获取大运旬空（空亡地支）
     *
     * @return string 旬空（如「戌亥」）
     */
    public function getXunKong(): string
    {
        return LunarUtil::getXunKong($this->getGanZhi());
    }

    /**
     * 获取本大运内 10 个流年
     *
     * 童限时按实际年数返回（不足 10 年）。
     *
     * @return list<LiuNian> 流年对象列表
     */
    public function getLiuNian(): array
    {
        return $this->getLiuNianBy(10);
    }

    /**
     * 获取本大运内指定数量的流年
     *
     * 童限（index &lt; 1）时 n 自动设为童限实际年数。
     *
     * @param int $n 流年数量（正式大运通常为 10）
     * @return list<LiuNian> 流年对象列表
     */
    public function getLiuNianBy(int $n): array
    {
        if ($this->index < 1) {
            $n = $this->end_year - $this->start_year + 1;
        }
        $l = [];
        for ($i = 0; $i < $n; $i++) {
            $l[] = new LiuNian($this, $i);
        }

        return $l;
    }

    /**
     * 获取本大运内 10 轮小运
     *
     * 童限时按实际年数返回（不足 10 年）。
     *
     * @return list<XiaoYun> 小运对象列表
     */
    public function getXiaoYun(): array
    {
        return $this->getXiaoYunBy(10);
    }

    /**
     * 获取本大运内指定数量的小运
     *
     * 童限（index &lt; 1）时 n 自动设为童限实际年数。
     *
     * @param int $n 小运数量（正式大运通常为 10）
     * @return list<XiaoYun> 小运对象列表
     */
    public function getXiaoYunBy(int $n): array
    {
        if ($this->index < 1) {
            $n = $this->end_year - $this->start_year + 1;
        }
        $l = [];
        for ($i = 0; $i < $n; $i++) {
            $l[] = new XiaoYun($this, $i, $this->yun->isForward());
        }

        return $l;
    }
}
