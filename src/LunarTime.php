<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 时辰
 *
 * 表示某一农历日中的一个时辰（时柱），含干支、神煞、宜忌及值时九星等派生信息。
 */
class LunarTime
{
    /**
     * 天干下标（0–9）
     *
     * @var int
     */
    private int $gan_index;

    /**
     * 地支下标（0–11）
     *
     * @var int
     */
    private int $zhi_index;

    /**
     * 所属农历日
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 构造时辰对象（内部使用，由 fromYmdHms 创建）
     *
     * @param int|float|string $lunarYear 农历年
     * @param int|float|string $lunarMonth 农历月（1–12，闰月为负，如闰二月为 -2）
     * @param int|float|string $lunarDay 农历日（1–30）
     * @param int|float|string $hour 公历小时
     * @param int|float|string $minute 公历分钟
     * @param int|float|string $second 公历秒
     */
    private function __construct(int|float|string $lunarYear, int|float|string $lunarMonth, int|float|string $lunarDay, int|float|string $hour, int|float|string $minute, int|float|string $second)
    {
        $this->lunar = Lunar::fromYmdHms($lunarYear, $lunarMonth, $lunarDay, $hour, $minute, $second);
        $this->zhi_index = LunarUtil::getTimeZhiIndex(sprintf('%02d:%02d', $hour, $minute));
        $this->gan_index = ($this->lunar->getDayGanIndexExact() % 5 * 2 + $this->zhi_index) % 10;
    }

    /**
     * 通过指定农历年月日时分秒获取时辰
     *
     * @param int|float|string $lunarYear 农历年
     * @param int|float|string $lunarMonth 农历月（1–12，闰月为负，如闰二月为 -2）
     * @param int|float|string $lunarDay 农历日（1–30）
     * @param int|float|string $hour 公历小时
     * @param int|float|string $minute 公历分钟
     * @param int|float|string $second 公历秒
     * @return self
     */
    public static function fromYmdHms(int|float|string $lunarYear, int|float|string $lunarMonth, int|float|string $lunarDay, int|float|string $hour, int|float|string $minute, int|float|string $second): self
    {
        return new LunarTime($lunarYear, $lunarMonth, $lunarDay, $hour, $minute, $second);
    }

    /**
     * 获取时辰生肖
     *
     * @return string 如「虎」
     */
    public function getShengXiao(): string
    {
        return LunarUtil::$sheng_xiao[$this->zhi_index + 1];
    }

    /**
     * 获取时辰地支
     *
     * @return string 地支，如「子」
     */
    public function getZhi(): string
    {
        return LunarUtil::$zhi[$this->zhi_index + 1];
    }

    /**
     * 获取时辰天干
     *
     * @return string 天干，如「甲」
     */
    public function getGan(): string
    {
        return LunarUtil::$gan[$this->gan_index + 1];
    }

    /**
     * 获取时辰干支（时柱）
     *
     * @return string 六十甲子干支
     */
    public function getGanZhi(): string
    {
        return $this->getGan() . $this->getZhi();
    }

    /**
     * 获取时辰喜神方位
     *
     * @return string 方位，如「艮」
     */
    public function getPositionXi(): string
    {
        return LunarUtil::$position_xi[$this->gan_index + 1];
    }

    /**
     * 获取时辰喜神方位描述
     *
     * @return string 方位描述，如「东北」
     */
    public function getPositionXiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionXi()];
    }

    /**
     * 获取时辰阳贵神方位
     *
     * @return string 方位，如「艮」
     */
    public function getPositionYangGui(): string
    {
        return LunarUtil::$position_yang_gui[$this->gan_index + 1];
    }

    /**
     * 获取时辰阳贵神方位描述
     *
     * @return string 方位描述，如「东北」
     */
    public function getPositionYangGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionYangGui()];
    }

    /**
     * 获取时辰阴贵神方位
     *
     * @return string 方位，如「艮」
     */
    public function getPositionYinGui(): string
    {
        return LunarUtil::$position_yin_gui[$this->gan_index + 1];
    }

    /**
     * 获取时辰阴贵神方位描述
     *
     * @return string 方位描述，如「东北」
     */
    public function getPositionYinGuiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionYinGui()];
    }

    /**
     * 获取时辰福神方位
     *
     * @param int $sect 流派，可选 1 或 2（默认流派 2）
     * @return string 方位，如「艮」
     */
    public function getPositionFu(int $sect = 2): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;
        return $fu[$this->gan_index + 1];
    }

    /**
     * 获取时辰福神方位（指定流派）
     *
     * @param int $sect 流派，可选 1 或 2
     * @return string 方位，如「艮」
     */
    public function getPositionFuBySect(int $sect): string
    {
        $fu = 1 == $sect ? LunarUtil::$position_fu : LunarUtil::$position_fu_2;
        return $fu[$this->gan_index + 1];
    }

    /**
     * 获取时辰福神方位描述
     *
     * @param int $sect 流派，可选 1 或 2（默认流派 2）
     * @return string 方位描述，如「东北」
     */
    public function getPositionFuDesc(int $sect = 2): string
    {
        return LunarUtil::$position_desc[$this->getPositionFu($sect)];
    }

    /**
     * 获取时辰福神方位描述（指定流派）
     *
     * @param int $sect 流派，可选 1 或 2
     * @return string 方位描述，如「东北」
     */
    public function getPositionFuDescBySect(int $sect): string
    {
        return LunarUtil::$position_desc[$this->getPositionFu($sect)];
    }

    /**
     * 获取时辰财神方位
     *
     * @return string 方位，如「艮」
     */
    public function getPositionCai(): string
    {
        return LunarUtil::$position_cai[$this->gan_index + 1];
    }

    /**
     * 获取时辰财神方位描述
     *
     * @return string 方位描述，如「东北」
     */
    public function getPositionCaiDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPositionCai()];
    }

    /**
     * 获取时冲地支
     *
     * @return string 时冲，如「申」
     */
    public function getChong(): string
    {
        return LunarUtil::$chong[$this->zhi_index];
    }

    /**
     * 获取无情之克的时冲天干
     *
     * @return string 时冲天干，如「甲」
     */
    public function getChongGan(): string
    {
        return LunarUtil::$chong_gan[$this->gan_index];
    }

    /**
     * 获取有情之克的时冲天干
     *
     * @return string 时冲天干，如「甲」
     */
    public function getChongGanTie(): string
    {
        return LunarUtil::$chong_gan_tie[$this->gan_index];
    }

    /**
     * 获取时冲生肖
     *
     * @return string 时冲生肖，如「猴」
     */
    public function getChongShengXiao(): string
    {
        $chong = $this->getChong();
        for ($i = 0, $j = count(LunarUtil::$zhi); $i < $j; $i++) {
            if (strcmp(LunarUtil::$zhi[$i], $chong) === 0) {
                return LunarUtil::$sheng_xiao[$i];
            }
        }
        return '';
    }

    /**
     * 获取时冲描述
     *
     * @return string 时冲描述，如「(壬申)猴」
     */
    public function getChongDesc(): string
    {
        return '(' . $this->getChongGan() . $this->getChong() . ')' . $this->getChongShengXiao();
    }

    /**
     * 获取时煞
     *
     * @return string 时煞，如「北」
     */
    public function getSha(): string
    {
        return LunarUtil::$sha[$this->getZhi()];
    }

    /**
     * 获取时辰纳音
     *
     * @return string 纳音，如「剑锋金」
     */
    public function getNaYin(): string
    {
        return LunarUtil::$nayin[$this->getGanZhi()];
    }

    /**
     * 获取值时天神
     *
     * @return string 值时天神
     */
    public function getTianShen(): string
    {
        return LunarUtil::$tian_shen[($this->zhi_index + LunarUtil::$zhi_tian_shen_offset[$this->lunar->getDayZhiExact()]) % 12 + 1];
    }

    /**
     * 获取值时天神类型
     *
     * @return string 黄道或黑道
     */
    public function getTianShenType(): string
    {
        return LunarUtil::$tian_shen_type[$this->getTianShen()];
    }

    /**
     * 获取值时天神吉凶
     *
     * @return string 吉或凶
     */
    public function getTianShenLuck(): string
    {
        return LunarUtil::$tian_shen_type_luck[$this->getTianShenType()];
    }

    /**
     * 获取时宜
     *
     * @return list<string> 宜事列表
     */
    public function getYi(): array
    {
        return LunarUtil::getTimeYi($this->lunar->getDayInGanZhiExact(), $this->getGanZhi());
    }

    /**
     * 获取时忌
     *
     * @return list<string> 忌事列表
     */
    public function getJi(): array
    {
        return LunarUtil::getTimeJi($this->lunar->getDayInGanZhiExact(), $this->getGanZhi());
    }

    /**
     * 获取值时九星
     *
     * 时家紫白星歌诀：三元时白最为佳，冬至阳生顺莫差，孟日七宫仲一白，季日四绿发萌芽，
     * 每把时辰起甲子，本时星耀照光华，时星移入中宫去，顺飞八方逐细查。
     * 夏至阴生逆回首，孟归三碧季加六，仲在九宫时起甲，依然掌中逆轮跨。
     *
     * @return NineStar 值时九星
     */
    public function getNineStar(): NineStar
    {
        //顺逆
        $solarYmd = $this->lunar->getSolar()->toYmd();
        $jie_qi_table = $this->lunar->getJieQiTable();
        $asc = false;
        if (strcmp($solarYmd, $jie_qi_table['冬至']->toYmd()) >= 0 && strcmp($solarYmd, $jie_qi_table['夏至']->toYmd()) < 0) {
            $asc = true;
        }
        $start = $asc ? 7 : 3;
        $dayZhi = $this->lunar->getDayZhi();
        if (strpos('子午卯酉', $dayZhi) !== false) {
            $start = $asc ? 1 : 9;
        } else if (strpos('辰戌丑未', $dayZhi) !== false) {
            $start = $asc ? 4 : 6;
        }
        $index = $asc ? $start + $this->zhi_index - 1 : $start - $this->zhi_index - 1;
        if ($index > 8) {
            $index -= 9;
        }
        if ($index < 0) {
            $index += 9;
        }
        return new NineStar($index);
    }

    /**
     * 获取天干下标
     *
     * @return int 0–9
     */
    public function getGanIndex(): int
    {
        return $this->gan_index;
    }

    /**
     * 获取地支下标
     *
     * @return int 0–11
     */
    public function getZhiIndex(): int
    {
        return $this->zhi_index;
    }

    /**
     * 获取时辰所在旬
     *
     * @return string 旬名
     */
    public function getXun(): string
    {
        return LunarUtil::getXun($this->getGanZhi());
    }

    /**
     * 获取值时空亡（旬空）
     *
     * @return string 空亡地支
     */
    public function getXunKong(): string
    {
        return LunarUtil::getXunKong($this->getGanZhi());
    }

    /**
     * 获取时辰起始时刻（时:分）
     *
     * @return string 如「00:00」「23:00」
     */
    public function getMinHm(): string
    {
        $hour = $this->lunar->getHour();
        if ($hour <1){
            return '00:00';
        } else if ($hour > 22) {
            return '23:00';
        }
        return sprintf('%02d:00', $hour % 2 == 0? $hour - 1 : $hour);
    }

    /**
     * 获取时辰结束时刻（时:分）
     *
     * @return string 如「00:59」「23:59」
     */
    public function getMaxHm(): string
    {
        $hour = $this->lunar->getHour();
        if ($hour <1){
            return '00:59';
        } else if ($hour > 22) {
            return '23:59';
        }
        return sprintf('%02d:59', $hour % 2 == 0? $hour : $hour + 1);
    }

    /**
     * 获取时辰干支字符串
     *
     * @return string 时柱干支
     */
    public function toString(): string
    {
        return $this->getGanZhi();
    }

    /**
     * 魔术方法：转为字符串
     *
     * @return string 时柱干支
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
