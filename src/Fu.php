<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 三伏
 *
 * 从夏至后第 3 个庚日起算：初伏 10 天、中伏 10 或 20 天、末伏 10 天。
 * 若夏至与立秋之间出现 4 个庚日则中伏为 10 天，出现 5 个庚日则中伏为 20 天。
 */
class Fu
{
    /**
     * 伏期名称（初伏、中伏、末伏）
     *
     * @var string
     */
    private string $name;

    /**
     * 当前伏期第几天（1–20，中伏 20 天时可为 11–20）
     *
     * @var int
     */
    private int $index;

    /**
     * 构造三伏对象
     *
     * @param string $name 伏期名称（初伏 / 中伏 / 末伏）
     * @param int $index 伏期第几天（从 1 起计）
     */
    public function __construct(string $name, int $index)
    {
        $this->name = $name;
        $this->index = $index;
    }

    /**
     * 获取伏期名称
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 设置伏期名称
     *
     * @param string $name 伏期名称
     * @return void
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * 获取伏期第几天
     *
     * @return int 从 1 起计
     */
    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * 设置伏期第几天
     *
     * @param int $index 从 1 起计
     * @return void
     */
    public function setIndex(int $index): void
    {
        $this->index = $index;
    }

    /**
     * 伏期名称简写
     *
     * @return string 如「初伏」
     */
    public function toString(): string
    {
        return $this->name;
    }

    /**
     * 伏期完整描述
     *
     * @return string 如「初伏第1天」
     */
    public function toFullString(): string
    {
        return $this->name . '第' . $this->index . '天';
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
