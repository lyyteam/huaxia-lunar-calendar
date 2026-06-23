<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 法定节假日安排条目
 *
 * 表示国务院公布的某一天节假日或调休安排，含节日名称、是否调休上班及对应正日日期。
 */
class Holiday
{
    /**
     * 当日日期（YYYY-MM-DD）
     *
     * @var string
     */
    private string $day;

    /**
     * 节日名称（如国庆节、春节）
     *
     * @var string
     */
    private string $name;

    /**
     * 是否为调休上班日（true 表示该日需上班）
     *
     * @var bool
     */
    private bool $work;

    /**
     * 关联的法定节日正日（YYYY-MM-DD）
     *
     * @var string
     */
    private string $target;

    /**
     * 构造节假日条目
     *
     * 日期参数支持 YYYY-MM-DD 或 YYYYMMDD 两种格式，内部统一为 YYYY-MM-DD。
     *
     * @param int|float|string $day 当日日期
     * @param string $name 节日名称
     * @param bool $work 是否调休上班（true 表示需上班）
     * @param string $target 关联节日正日（格式同 $day）
     */
    public function __construct(int|float|string $day, string $name, bool $work, string $target)
    {
        if (str_contains((string)$day, '-')) {
            $this->day = (string)$day;
        } else {
            $dayStr = (string)$day;
            $this->day = substr($dayStr, 0, 4) . '-' . substr($dayStr, 4, 2) . '-' . substr($dayStr, 6, 2);
        }
        $this->name = $name;
        $this->work = $work;
        if (str_contains($target, '-')) {
            $this->target = $target;
        } else {
            $targetStr = $target;
            $this->target = substr($targetStr, 0, 4) . '-' . substr($targetStr, 4, 2) . '-' . substr($targetStr, 6, 2);
        }
    }

    /**
     * 获取当日日期
     *
     * @return string YYYY-MM-DD
     */
    public function getDay(): string
    {
        return $this->day;
    }

    /**
     * 设置当日日期
     *
     * @param int|float|string $day 日期（YYYY-MM-DD 或 YYYYMMDD）
     * @return void
     */
    public function setDay(int|float|string $day): void
    {
        $this->day = (string)$day;
    }

    /**
     * 获取节日名称
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 设置节日名称
     *
     * @param string $name 节日名称
     * @return void
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * 是否为调休上班日
     *
     * @return bool true 表示该日需上班
     */
    public function isWork(): bool
    {
        return $this->work;
    }

    /**
     * 设置是否调休上班
     *
     * @param bool $work true 表示该日需上班
     * @return void
     */
    public function setWork(bool $work): void
    {
        $this->work = $work;
    }

    /**
     * 获取关联节日正日
     *
     * @return string YYYY-MM-DD
     */
    public function getTarget(): string
    {
        return $this->target;
    }

    /**
     * 设置关联节日正日
     *
     * @param string $target 节日正日（YYYY-MM-DD）
     * @return void
     */
    public function setTarget(string $target): void
    {
        $this->target = $target;
    }

    /**
     * 节假日条目简写
     *
     * @return string 如「2024-10-01 国庆节  2024-10-01」或含「调休」标记
     */
    public function toString(): string
    {
        return $this->day . ' ' . $this->name . ($this->work ? '调休' : '') . ' ' . $this->target;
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
