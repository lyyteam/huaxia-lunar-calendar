<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 小运
 *
 * 大运内的逐年干支运势。
 */
class XiaoYun
{
    /**
     * 序数（0–9）
     *
     * @var int
     */
    private int $index;

    /**
     * 所属大运
     *
     * @var DaYun
     */
    private DaYun $da_yun;

    /**
     * 公历年
     *
     * @var int
     */
    private int $year;

    /**
     * 虚岁年龄
     *
     * @var int
     */
    private int $age;

    /**
     * 农历日期
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 是否顺推
     *
     * @var bool
     */
    private bool $forward;

    /**
     * 构造小运对象
     *
     * @param DaYun $da_yun 所属大运
     * @param int $index 序数（0 起计）
     * @param bool $forward 是否顺推
     */
    public function __construct(DaYun $da_yun, int $index, bool $forward)
    {
        $this->da_yun = $da_yun;
        $this->lunar = $da_yun->getLunar();
        $this->index = $index;
        $this->year = $da_yun->getStartYear() + $index;
        $this->age = $da_yun->getStartAge() + $index;
        $this->forward = $forward;
    }

    /**
     * 获取序数
     *
     * @return int 序数
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 获取所属大运
     *
     * @return DaYun 大运
     */
    public function getDaYun(): DaYun
    {
        return $this->da_yun;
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
     * 获取虚岁年龄
     *
     * @return int 年龄
     */
    public function getAge(): int
    {
        return $this->age;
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
     * 是否顺推
     *
     * @return bool 顺推为 true
     */
    public function isForward(): bool
    {
        return $this->forward;
    }

    /**
     * 获取小运干支
     *
     * @return string 六十甲子
     */
    public function getGanZhi(): string
    {
        $offset = LunarUtil::getJiaZiIndex($this->lunar->getTimeInGanZhi());
        $add = $this->index + 1;
        if ($this->da_yun->getIndex() > 0) {
            $add += $this->da_yun->getStartAge() - 1;
        }
        $offset += $this->forward ? $add : -$add;
        $size = count(LunarUtil::$jia_zi);
        while ($offset < 0) {
            $offset += $size;
        }
        $offset %= $size;
        return LunarUtil::$jia_zi[$offset];
    }

    /**
     * 获取小运所在旬
     *
     * @return string 旬名
     */
    public function getXun(): string
    {
        return LunarUtil::getXun($this->getGanZhi());
    }

    /**
     * 获取小运旬空
     *
     * @return string 空亡地支
     */
    public function getXunKong(): string
    {
        return LunarUtil::getXunKong($this->getGanZhi());
    }
}
