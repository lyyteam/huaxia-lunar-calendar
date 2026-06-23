<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 佛历因果犯忌
 *
 * 表示佛历中某一日的禁忌条目，含名称、后果、是否每月重复及补充说明。
 */
class FotoFestival
{
    /**
     * 犯忌名称
     *
     * @var string
     */
    private string $name;

    /**
     * 犯忌后果说明
     *
     * @var string
     */
    private string $result;

    /**
     * 是否每月同日均犯此忌（如月朔、月望等）
     *
     * @var bool
     */
    private bool $every_month;

    /**
     * 补充备注（如特殊月份的处理说明）
     *
     * @var string
     */
    private string $remark;

    /**
     * 构造佛历因果犯忌条目
     *
     * @param string $name 犯忌名称
     * @param string|null $result 犯忌后果，null 视为空字符串
     * @param bool $everyMonth 是否每月重复，默认 false
     * @param string|null $remark 补充备注，null 视为空字符串
     */
    public function __construct(
        string $name,
        ?string $result = null,
        bool $everyMonth = false,
        ?string $remark = null
    ) {
        $this->name = $name;
        $this->result = $result ?? '';
        $this->every_month = $everyMonth;
        $this->remark = $remark ?? '';
    }

    /**
     * 获取犯忌名称
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 获取犯忌后果说明
     *
     * @return string
     */
    public function getResult(): string
    {
        return $this->result;
    }

    /**
     * 是否每月同日均犯此忌
     *
     * @return bool
     */
    public function isEveryMonth(): bool
    {
        return $this->every_month;
    }

    /**
     * 获取补充备注
     *
     * @return string
     */
    public function getRemark(): string
    {
        return $this->remark;
    }

    /**
     * 犯忌名称简写
     *
     * @return string
     */
    public function toString(): string
    {
        return $this->name;
    }

    /**
     * 犯忌完整描述（名称 + 后果 + 备注，非空部分以空格连接）
     *
     * @return string
     */
    public function toFullString(): string
    {
        $s = $this->name;
        if ($this->result !== '') {
            $s .= ' ' . $this->result;
        }
        if ($this->remark !== '') {
            $s .= ' ' . $this->remark;
        }

        return $s;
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
