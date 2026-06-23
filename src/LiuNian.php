<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 流年
 *
 * 表示大运中的某一个公历流年，含虚岁、流年干支、旬空及下属流月。
 * 序数 index 为 0–9，对应该步大运内的第 1–10 年。
 */
class LiuNian
{
    /**
     * 所属大运
     *
     * @var DaYun
     */
    private DaYun $daYun;

    /**
     * 出生农历对象（与大运同源）
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 流年序数（0–9，对应该步大运内第几年）
     *
     * @var int
     */
    private int $index;

    /**
     * 流年公历年份
     *
     * @var int
     */
    private int $year;

    /**
     * 流年虚岁（出生当年为 1 岁）
     *
     * @var int
     */
    private int $age;

    /**
     * 构造流年对象
     *
     * @param DaYun $daYun 所属大运
     * @param int $index 流年序数（0–9）
     */
    public function __construct(DaYun $daYun, int $index)
    {
        $this->daYun = $daYun;
        $this->lunar = $daYun->getLunar();
        $this->index = $index;
        $this->year = $daYun->getStartYear() + $index;
        $this->age = $daYun->getStartAge() + $index;
    }

    /**
     * 获取所属大运
     *
     * @return DaYun
     */
    public function getDaYun(): DaYun
    {
        return $this->daYun;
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
     * 获取流年序数
     *
     * @return int 0–9
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 获取流年公历年份
     *
     * @return int
     */
    public function getYear(): int
    {
        return $this->year;
    }

    /**
     * 获取流年虚岁
     *
     * @return int
     */
    public function getAge(): int
    {
        return $this->age;
    }

    /**
     * 获取流年干支
     *
     * 以立春年干支为基准，结合大运序数与流年序数推算。
     *
     * @return string 六十甲子干支
     */
    public function getGanZhi(): string
    {
        $jieQi = $this->lunar->getJieQiTable();
        $offset = LunarUtil::getJiaZiIndex($jieQi['立春']->getLunar()->getYearInGanZhiExact()) + $this->index;
        if ($this->daYun->getIndex() > 0) {
            $offset += $this->daYun->getStartAge() - 1;
        }
        $offset %= count(LunarUtil::$jia_zi);

        return LunarUtil::$jia_zi[$offset];
    }

    /**
     * 获取流年所在旬
     *
     * @return string 旬名（如「甲子旬」）
     */
    public function getXun(): string
    {
        return LunarUtil::getXun($this->getGanZhi());
    }

    /**
     * 获取流年旬空（空亡地支）
     *
     * @return string 旬空（如「戌亥」）
     */
    public function getXunKong(): string
    {
        return LunarUtil::getXunKong($this->getGanZhi());
    }

    /**
     * 获取本流年 12 个流月
     *
     * @return list<LiuYue> 流月对象列表
     */
    public function getLiuYue(): array
    {
        $l = [];
        for ($i = 0; $i < 12; $i++) {
            $l[] = new LiuYue($this, $i);
        }

        return $l;
    }
}
