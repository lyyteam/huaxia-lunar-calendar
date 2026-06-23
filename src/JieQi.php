<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 节气
 *
 * 表示某一节气（节或气）的名称及其精确公历时刻，用于农历换月、八字排盘等。
 */
class JieQi
{
    /**
     * 节气名称（如立春、雨水）
     *
     * @var string
     */
    private string $name;

    /**
     * 是否为「节」（奇数下标，如立春、惊蛰）
     *
     * @var bool
     */
    private bool $jie = false;

    /**
     * 是否为「气」（偶数下标，如冬至、雨水）
     *
     * @var bool
     */
    private bool $qi = false;

    /**
     * 节气时刻对应的公历对象
     *
     * @var Solar
     */
    private Solar $solar;

    /**
     * 构造节气对象
     *
     * @param string $name 节气名称
     * @param Solar $solar 节气时刻公历对象
     */
    public function __construct(string $name, Solar $solar)
    {
        $this->setName($name);
        $this->solar = $solar;
    }

    /**
     * 设置节气名称，并据 {@see Lunar::$JIE_QI} 下标自动判定节/气
     *
     * 下标为偶数标记为气，奇数标记为节。
     *
     * @param string $name 节气名称
     * @return void
     */
    public function setName(string $name): void
    {
        $this->name = $name;
        $this->jie = false;
        $this->qi = false;
        for ($i = 0, $j = count(Lunar::$JIE_QI); $i < $j; $i++) {
            if ($name === Lunar::$JIE_QI[$i]) {
                if ($i % 2 === 0) {
                    $this->qi = true;
                } else {
                    $this->jie = true;
                }

                return;
            }
        }
    }

    /**
     * 获取节气名称
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 是否为「节」
     *
     * @return bool
     */
    public function isJie(): bool
    {
        return $this->jie;
    }

    /**
     * 是否为「气」
     *
     * @return bool
     */
    public function isQi(): bool
    {
        return $this->qi;
    }

    /**
     * 获取节气时刻公历对象
     *
     * @return Solar
     */
    public function getSolar(): Solar
    {
        return $this->solar;
    }

    /**
     * 设置节气时刻公历对象
     *
     * @param Solar $solar 公历对象
     * @return void
     */
    public function setSolar(Solar $solar): void
    {
        $this->solar = $solar;
    }

    /**
     * 节气名称简写
     *
     * @return string
     */
    public function toString(): string
    {
        return $this->name;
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
}
