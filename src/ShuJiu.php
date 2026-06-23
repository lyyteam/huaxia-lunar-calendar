<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 数九
 *
 * 从冬至起算，每九天为一「九」，共九九八十一天。
 */
class ShuJiu
{
    /**
     * 名称，如一九、二九
     *
     * @var string
     */
    private string $name;

    /**
     * 当前数九第几天（1–9）
     *
     * @var int
     */
    private int $index;

    /**
     * 构造数九对象
     *
     * @param string $name 数九名称
     * @param int $index 第几天（1–9）
     */
    public function __construct(string $name, int $index)
    {
        $this->name = $name;
        $this->index = $index;
    }

    /**
     * 获取数九名称
     *
     * @return string 如「一九」
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 设置数九名称
     *
     * @param string $name 数九名称
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * 获取第几天
     *
     * @return int 1–9
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 设置第几天
     *
     * @param int $index 1–9
     */
    public function setIndex(int $index): void
    {
        $this->index = $index;
    }

    /**
     * 获取简短字符串表示
     *
     * @return string 数九名称
     */
    public function toString(): string
    {
        return $this->name;
    }

    /**
     * 获取完整字符串表示
     *
     * @return string 如「一九第3天」
     */
    public function toFullString(): string
    {
        return $this->name . '第' . $this->index . '天';
    }

    /**
     * 魔术方法：转为字符串
     *
     * @return string 数九名称
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
