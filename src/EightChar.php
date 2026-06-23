<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 八字（四柱）
 *
 * 基于农历对象计算年、月、日、时四柱干支及其藏干、十神、纳音、地势等，
 * 并支持胎元、胎息、命宫、身宫及大运（运）推算。
 */
class EightChar
{
    /**
     * 晚子时流派：1 日柱按次日，2 日柱按当天（默认）
     *
     * @var int
     */
    private int $sect = 2;

    /**
     * 出生时刻对应的农历对象
     *
     * @var Lunar
     */
    private Lunar $lunar;

    /**
     * 日干对应的长生十二神起始地支偏移（阳干顺、阴干逆推算用）
     *
     * @var array<string, int>
     */
    private static array $chang_sheng_offset = [
        '甲' => 1,
        '丙' => 10,
        '戊' => 10,
        '庚' => 7,
        '壬' => 4,
        '乙' => 6,
        '丁' => 9,
        '己' => 9,
        '辛' => 0,
        '癸' => 3,
    ];

    /**
     * 月支表（下标 0 为空，1–12 为正月起寅）
     *
     * @var list<string>
     */
    public static array $month_zhi = ['', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥', '子', '丑'];

    /**
     * 长生十二神名称
     *
     * @var list<string>
     */
    public static array $chang_sheng = ['长生', '沐浴', '冠带', '临官', '帝旺', '衰', '病', '死', '墓', '绝', '胎', '养'];

    /**
     * 构造八字对象
     *
     * @param Lunar $lunar 出生农历对象
     */
    public function __construct(Lunar $lunar)
    {
        $this->lunar = $lunar;
    }

    /**
     * 由农历对象创建八字实例
     *
     * @param Lunar $lunar 出生农历对象
     * @return self
     */
    public static function fromLunar(Lunar $lunar): self
    {
        return new self($lunar);
    }

    /**
     * 四柱干支字符串（空格分隔）
     *
     * @return string 如「甲子 丙寅 戊辰 庚申」
     */
    public function toString(): string
    {
        return $this->getYear() . ' ' . $this->getMonth() . ' ' . $this->getDay() . ' ' . $this->getTime();
    }

    /**
     * 魔术方法，同 {@see toString()}
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * 获取晚子时流派编号
     *
     * @return int 1 日柱按次日，2 日柱按当天
     */
    public function getSect(): int
    {
        return $this->sect;
    }

    /**
     * 设置晚子时流派
     *
     * @param int $sect 1 日柱按次日，2 日柱按当天（其他值视为 2）
     * @return void
     */
    public function setSect(int $sect): void
    {
        $this->sect = ($sect === 1) ? 1 : 2;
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
     * 获取年柱干支
     *
     * @return string
     */
    public function getYear(): string
    {
        return $this->lunar->getYearInGanZhiExact();
    }

    /**
     * 获取年干
     *
     * @return string
     */
    public function getYearGan(): string
    {
        return $this->lunar->getYearGanExact();
    }

    /**
     * 获取年支
     *
     * @return string
     */
    public function getYearZhi(): string
    {
        return $this->lunar->getYearZhiExact();
    }

    /**
     * 获取年柱地支藏干（1–3 个，含主气、余气、杂气）
     *
     * @return list<string>
     */
    public function getYearHideGan(): array
    {
        return LunarUtil::$zhi_hide_gan[$this->getYearZhi()];
    }

    /**
     * 获取年柱五行（天干五行 + 地支五行）
     *
     * @return string
     */
    public function getYearWuXing(): string
    {
        return LunarUtil::$wu_xing_gan[$this->getYearGan()] . LunarUtil::$wu_xing_zhi[$this->getYearZhi()];
    }

    /**
     * 获取年柱纳音
     *
     * @return string
     */
    public function getYearNaYin(): string
    {
        return LunarUtil::$nayin[$this->getYear()];
    }

    /**
     * 获取年柱天干十神（相对日干）
     *
     * @return string
     */
    public function getYearShiShenGan(): string
    {
        return LunarUtil::$shi_shen[$this->getDayGan() . $this->getYearGan()];
    }

    /**
     * 计算指定地支藏干相对日干的十神列表
     *
     * @param string $zhi 地支
     * @return list<string>
     */
    private function getShiShenZhi(string $zhi): array
    {
        $hideGan = LunarUtil::$zhi_hide_gan[$zhi];
        $l = [];
        foreach ($hideGan as $gan) {
            $l[] = LunarUtil::$shi_shen[$this->getDayGan() . $gan];
        }

        return $l;
    }

    /**
     * 获取年柱地支十神（1–3 个）
     *
     * @return list<string>
     */
    public function getYearShiShenZhi(): array
    {
        return $this->getShiShenZhi($this->getYearZhi());
    }

    /**
     * 根据地支序号计算地势（长生十二神）
     *
     * @param int $zhiIndex 地支序号（0–11）
     * @return string 地势名
     */
    private function getDiShi(int $zhiIndex): string
    {
        $index = self::$chang_sheng_offset[$this->getDayGan()] + ($this->getDayGanIndex() % 2 === 0 ? $zhiIndex : -$zhiIndex);
        if ($index >= 12) {
            $index -= 12;
        }
        if ($index < 0) {
            $index += 12;
        }

        return self::$chang_sheng[$index];
    }

    /**
     * 获取年柱地势（长生十二神）
     *
     * @return string
     */
    public function getYearDiShi(): string
    {
        return $this->getDiShi($this->lunar->getYearZhiIndexExact());
    }

    /**
     * 获取月柱干支
     *
     * @return string
     */
    public function getMonth(): string
    {
        return $this->lunar->getMonthInGanZhiExact();
    }

    /**
     * 获取月干
     *
     * @return string
     */
    public function getMonthGan(): string
    {
        return $this->lunar->getMonthGanExact();
    }

    /**
     * 获取月支
     *
     * @return string
     */
    public function getMonthZhi(): string
    {
        return $this->lunar->getMonthZhiExact();
    }

    /**
     * 获取月柱地支藏干（1–3 个）
     *
     * @return list<string>
     */
    public function getMonthHideGan(): array
    {
        return LunarUtil::$zhi_hide_gan[$this->getMonthZhi()];
    }

    /**
     * 获取月柱五行
     *
     * @return string
     */
    public function getMonthWuXing(): string
    {
        return LunarUtil::$wu_xing_gan[$this->getMonthGan()] . LunarUtil::$wu_xing_zhi[$this->getMonthZhi()];
    }

    /**
     * 获取月柱纳音
     *
     * @return string
     */
    public function getMonthNaYin(): string
    {
        return LunarUtil::$nayin[$this->getMonth()];
    }

    /**
     * 获取月柱天干十神
     *
     * @return string
     */
    public function getMonthShiShenGan(): string
    {
        return LunarUtil::$shi_shen[$this->getDayGan() . $this->getMonthGan()];
    }

    /**
     * 获取月柱地支十神（1–3 个）
     *
     * @return list<string>
     */
    public function getMonthShiShenZhi(): array
    {
        return $this->getShiShenZhi($this->getMonthZhi());
    }

    /**
     * 获取月柱地势（长生十二神）
     *
     * @return string
     */
    public function getMonthDiShi(): string
    {
        return $this->getDiShi($this->lunar->getMonthZhiIndexExact());
    }

    /**
     * 获取日柱干支（受晚子时流派影响）
     *
     * @return string
     */
    public function getDay(): string
    {
        return ($this->sect === 2) ? $this->lunar->getDayInGanZhiExact2() : $this->lunar->getDayInGanZhiExact();
    }

    /**
     * 获取日干
     *
     * @return string
     */
    public function getDayGan(): string
    {
        return ($this->sect === 2) ? $this->lunar->getDayGanExact2() : $this->lunar->getDayGanExact();
    }

    /**
     * 获取日支
     *
     * @return string
     */
    public function getDayZhi(): string
    {
        return ($this->sect === 2) ? $this->lunar->getDayZhiExact2() : $this->lunar->getDayZhiExact();
    }

    /**
     * 获取日柱地支藏干（1–3 个）
     *
     * @return list<string>
     */
    public function getDayHideGan(): array
    {
        return LunarUtil::$zhi_hide_gan[$this->getDayZhi()];
    }

    /**
     * 获取日柱五行
     *
     * @return string
     */
    public function getDayWuXing(): string
    {
        return LunarUtil::$wu_xing_gan[$this->getDayGan()] . LunarUtil::$wu_xing_zhi[$this->getDayZhi()];
    }

    /**
     * 获取日柱纳音
     *
     * @return string
     */
    public function getDayNaYin(): string
    {
        return LunarUtil::$nayin[$this->getDay()];
    }

    /**
     * 获取日柱天干十神（固定为「日主」）
     *
     * @return string
     */
    public function getDayShiShenGan(): string
    {
        return '日主';
    }

    /**
     * 获取日柱地支十神（1–3 个）
     *
     * @return list<string>
     */
    public function getDayShiShenZhi(): array
    {
        return $this->getShiShenZhi($this->getDayZhi());
    }

    /**
     * 获取日干序号（0–9）
     *
     * @return int
     */
    public function getDayGanIndex(): int
    {
        return ($this->sect === 2) ? $this->lunar->getDayGanIndexExact2() : $this->lunar->getDayGanIndexExact();
    }

    /**
     * 获取日支序号（0–11）
     *
     * @return int
     */
    public function getDayZhiIndex(): int
    {
        return ($this->sect === 2) ? $this->lunar->getDayZhiIndexExact2() : $this->lunar->getDayZhiIndexExact();
    }

    /**
     * 获取日柱地势（长生十二神）
     *
     * @return string
     */
    public function getDayDiShi(): string
    {
        return $this->getDiShi($this->getDayZhiIndex());
    }

    /**
     * 获取时柱干支（受晚子时流派影响）
     *
     * @return string
     */
    public function getTime(): string
    {
        return ($this->sect === 2) ? $this->lunar->getTimeInGanZhiExact2() : $this->lunar->getTimeInGanZhi();
    }

    /**
     * 获取时干
     *
     * @return string
     */
    public function getTimeGan(): string
    {
        return ($this->sect === 2) ? $this->lunar->getTimeGanExact2() : $this->lunar->getTimeGan();
    }

    /**
     * 获取时支
     *
     * @return string
     */
    public function getTimeZhi(): string
    {
        return $this->lunar->getTimeZhi();
    }

    /**
     * 获取时柱地支藏干（1–3 个）
     *
     * @return list<string>
     */
    public function getTimeHideGan(): array
    {
        return LunarUtil::$zhi_hide_gan[$this->getTimeZhi()];
    }

    /**
     * 获取时柱五行
     *
     * @return string
     */
    public function getTimeWuXing(): string
    {
        return LunarUtil::$wu_xing_gan[$this->getTimeGan()] . LunarUtil::$wu_xing_zhi[$this->getTimeZhi()];
    }

    /**
     * 获取时柱纳音
     *
     * @return string
     */
    public function getTimeNaYin(): string
    {
        return LunarUtil::$nayin[$this->getTime()];
    }

    /**
     * 获取时柱天干十神
     *
     * @return string
     */
    public function getTimeShiShenGan(): string
    {
        return LunarUtil::$shi_shen[$this->getDayGan() . $this->getTimeGan()];
    }

    /**
     * 获取时柱地支十神（1–3 个）
     *
     * @return list<string>
     */
    public function getTimeShiShenZhi(): array
    {
        return $this->getShiShenZhi($this->getTimeZhi());
    }

    /**
     * 获取时柱地势（长生十二神）
     *
     * @return string
     */
    public function getTimeDiShi(): string
    {
        return $this->getDiShi($this->lunar->getTimeZhiIndex());
    }

    /**
     * 获取胎元干支（月柱进一、月支进三）
     *
     * @return string
     */
    public function getTaiYuan(): string
    {
        $ganIndex = $this->lunar->getMonthGanIndexExact() + 1;
        if ($ganIndex >= 10) {
            $ganIndex -= 10;
        }
        $zhiIndex = $this->lunar->getMonthZhiIndexExact() + 3;
        if ($zhiIndex >= 12) {
            $zhiIndex -= 12;
        }

        return LunarUtil::$gan[$ganIndex + 1] . LunarUtil::$zhi[$zhiIndex + 1];
    }

    /**
     * 获取胎元纳音
     *
     * @return string
     */
    public function getTaiYuanNaYin(): string
    {
        return LunarUtil::$nayin[$this->getTaiYuan()];
    }

    /**
     * 获取胎息干支（日干五合、日支六合）
     *
     * @return string
     */
    public function getTaiXi(): string
    {
        $ganIndex = ($this->sect === 2) ? $this->lunar->getDayGanIndexExact2() : $this->lunar->getDayGanIndexExact();
        $zhiIndex = ($this->sect === 2) ? $this->lunar->getDayZhiIndexExact2() : $this->lunar->getDayZhiIndexExact();

        return LunarUtil::$he_gan_5[$ganIndex] . LunarUtil::$he_zhi_6[$zhiIndex];
    }

    /**
     * 获取胎息纳音
     *
     * @return string
     */
    public function getTaiXiNaYin(): string
    {
        return LunarUtil::$nayin[$this->getTaiXi()];
    }

    /**
     * 获取命宫干支
     *
     * @return string
     */
    public function getMingGong(): string
    {
        $offset = LunarUtil::index($this->getMonthZhi(), self::$month_zhi, 0)
            + LunarUtil::index($this->getTimeZhi(), self::$month_zhi, 0);
        $offset = ($offset >= 14 ? 26 : 14) - $offset;
        $ganIndex = ($this->lunar->getYearGanIndexExact() + 1) * 2 + $offset;
        while ($ganIndex > 10) {
            $ganIndex -= 10;
        }

        return sprintf('%s%s', LunarUtil::$gan[$ganIndex], self::$month_zhi[$offset]);
    }

    /**
     * 获取命宫纳音
     *
     * @return string
     */
    public function getMingGongNaYin(): string
    {
        return LunarUtil::$nayin[$this->getMingGong()];
    }

    /**
     * 获取身宫干支
     *
     * @return string
     */
    public function getShenGong(): string
    {
        $offset = LunarUtil::index($this->getMonthZhi(), self::$month_zhi, 0)
            + LunarUtil::index($this->getTimeZhi(), LunarUtil::$zhi, 0);
        if ($offset > 12) {
            $offset -= 12;
        }
        $ganIndex = ($this->lunar->getYearGanIndexExact() + 1) * 2 + $offset;
        while ($ganIndex > 10) {
            $ganIndex -= 10;
        }

        return sprintf('%s%s', LunarUtil::$gan[$ganIndex], self::$month_zhi[$offset]);
    }

    /**
     * 获取身宫纳音
     *
     * @return string
     */
    public function getShenGongNaYin(): string
    {
        return LunarUtil::$nayin[$this->getShenGong()];
    }

    /**
     * 获取大运（运）对象
     *
     * @param int $gender 性别，1 男，0 女
     * @param int $sect 起运流派：1 按天/时辰（3 天 1 年）；2 按分钟
     * @return Yun
     */
    public function getYun(int $gender, int $sect = 1): Yun
    {
        return new Yun($this, $gender, $sect);
    }

    /**
     * 按指定流派获取大运（运）对象
     *
     * @param int $gender 性别，1 男，0 女
     * @param int $sect 起运流派：1 按天/时辰；2 按分钟
     * @return Yun
     */
    public function getYunBySect(int $gender, int $sect): Yun
    {
        return new Yun($this, $gender, $sect);
    }

    /**
     * 获取年柱所在旬
     *
     * @return string
     */
    public function getYearXun(): string
    {
        return $this->lunar->getYearXunExact();
    }

    /**
     * 获取年柱旬空（空亡）
     *
     * @return string
     */
    public function getYearXunKong(): string
    {
        return $this->lunar->getYearXunKongExact();
    }

    /**
     * 获取月柱所在旬
     *
     * @return string
     */
    public function getMonthXun(): string
    {
        return $this->lunar->getMonthXunExact();
    }

    /**
     * 获取月柱旬空（空亡）
     *
     * @return string
     */
    public function getMonthXunKong(): string
    {
        return $this->lunar->getMonthXunKongExact();
    }

    /**
     * 获取日柱所在旬
     *
     * @return string
     */
    public function getDayXun(): string
    {
        return ($this->sect === 2) ? $this->lunar->getDayXunExact2() : $this->lunar->getDayXunExact();
    }

    /**
     * 获取日柱旬空（空亡）
     *
     * @return string
     */
    public function getDayXunKong(): string
    {
        return ($this->sect === 2) ? $this->lunar->getDayXunKongExact2() : $this->lunar->getDayXunKongExact();
    }

    /**
     * 获取时柱所在旬
     *
     * @return string
     */
    public function getTimeXun(): string
    {
        return $this->lunar->getTimeXun();
    }

    /**
     * 获取时柱旬空（空亡）
     *
     * @return string
     */
    public function getTimeXunKong(): string
    {
        return $this->lunar->getTimeXunKong();
    }
}
