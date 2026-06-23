<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 道历节日
 */
class TaoFestival
{
    /**
     * 节日名称
     *
     * @var string
     */
    private string $name;

    /**
     * 备注说明
     *
     * @var string
     */
    private string $remark;

    /**
     * 构造道历节日对象
     *
     * @param string $name 节日名称
     * @param string|null $remark 备注（可选）
     */
    public function __construct(string $name, ?string $remark = null)
    {
        $this->name = $name;
        $this->remark = null == $remark ? '' : $remark;
    }

    /**
     * 获取节日名称
     *
     * @return string 名称
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 获取备注
     *
     * @return string 备注
     */
    public function getRemark(): string
    {
        return $this->remark;
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 节日名称
     */
    public function toString(): string
    {
        return $this->name;
    }

    /**
     * 获取完整字符串表示（含备注）
     *
     * @return string 如「元始天尊圣诞[备注]」
     */
    public function toFullString(): string
    {
        $s = $this->name;
        if (null != $this->remark && strlen($this->remark) > 0) {
            $s .= '[' . $this->remark . ']';
        }
        return $s;
    }

    /**
     * 魔术方法：转为字符串
     *
     * @return string 节日名称
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
