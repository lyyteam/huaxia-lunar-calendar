<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 流月
 *
 * 表示流年中的某一个农历月份，含中文月名、月柱干支及旬空。
 * 序数 index 为 0–11，对应正月至腊月。
 */
class LiuYue
{
    /**
     * 所属流年
     *
     * @var LiuNian
     */
    private LiuNian $liu_nian;

    /**
     * 流月序数（0–11，0 为正月，11 为腊月）
     *
     * @var int
     */
    private int $index;

    /**
     * 构造流月对象
     *
     * @param LiuNian $liuNian 所属流年
     * @param int $index 流月序数（0–11）
     */
    public function __construct(LiuNian $liuNian, int $index)
    {
        $this->liu_nian = $liuNian;
        $this->index = $index;
    }

    /**
     * 获取所属流年
     *
     * @return LiuNian
     */
    public function getLiuNian(): LiuNian
    {
        return $this->liu_nian;
    }

    /**
     * 获取流月序数
     *
     * @return int 0–11
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 获取农历月份中文名
     *
     * @return string 如「正」「二」
     */
    public function getMonthInChinese(): string
    {
        return LunarUtil::$month[$this->index + 1];
    }

    /**
     * 获取流月干支（月柱）
     *
     * 以流年天干按五虎遁推月干，月支从寅起顺排。
     *
     * @return string 六十甲子干支
     */
    public function getGanZhi(): string
    {
        $offset = 0;
        $liuNianGanZhi = $this->liu_nian->getGanZhi();
        $yearGan = substr($liuNianGanZhi, 0, (int) (strlen($liuNianGanZhi) / 2));
        if ($yearGan === '甲' || $yearGan === '己') {
            $offset = 2;
        } elseif ($yearGan === '乙' || $yearGan === '庚') {
            $offset = 4;
        } elseif ($yearGan === '丙' || $yearGan === '辛') {
            $offset = 6;
        } elseif ($yearGan === '丁' || $yearGan === '壬') {
            $offset = 8;
        }
        $gan = LunarUtil::$gan[($this->index + $offset) % 10 + 1];
        $zhi = LunarUtil::$zhi[($this->index + LunarUtil::$base_month_zhi_index) % 12 + 1];

        return $gan . $zhi;
    }

    /**
     * 获取流月所在旬
     *
     * @return string 旬名（如「甲子旬」）
     */
    public function getXun(): string
    {
        return LunarUtil::getXun($this->getGanZhi());
    }

    /**
     * 获取流月旬空（空亡地支）
     *
     * @return string 旬空（如「戌亥」）
     */
    public function getXunKong(): string
    {
        return LunarUtil::getXunKong($this->getGanZhi());
    }
}
