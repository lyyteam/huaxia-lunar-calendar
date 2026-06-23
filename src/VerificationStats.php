<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

/**
 * 自动化验证规模统计
 *
 * 与 tests/run.php 同步，供文档与 API 引用。
 */
final class VerificationStats
{
    /** 1950–2050 全 24 节气双锁项数 */
    public const JIE_QI_FULL_LOCK = 2424;

    /** 1900–2100 每 10 年节气抽样项数 */
    public const JIE_QI_HISTORICAL_SAMPLE = 504;

    /** 已发布锚点对照条数 */
    public const PUBLISHED_ANCHORS = 195;

    /** 属性测试断言总数 */
    public const PROPERTY_ASSERTIONS = 5600;

    /** 算法快照回归用例数 */
    public const ALGORITHM_SNAPSHOT_CASES = 500;

    /** 程序化四柱快照用例数 */
    public const BAZI_GENERATED_CASES = 120;

    /** 权威对照 fixture 用例数 */
    public const BAZI_FIXTURE_CASES = 14;

    /**
     * 获取验证规模摘要
     *
     * @return array<string, int|string> 键值摘要
     */
    public static function summary(): array
    {
        return [
            'engine'              => '寿星天文历 ShouXingUtil',
            'jieQiPrecision'      => 'second',
            'jieQiFullLock'       => self::JIE_QI_FULL_LOCK,
            'jieQiHistorical'     => self::JIE_QI_HISTORICAL_SAMPLE,
            'publishedAnchors'    => self::PUBLISHED_ANCHORS,
            'externalSource'      => 'HKO 2019-2026 + PMO seconds',
            'baziRegressionCases' => self::BAZI_FIXTURE_CASES + self::BAZI_GENERATED_CASES + self::ALGORITHM_SNAPSHOT_CASES,
            'propertyAssertions'  => self::PROPERTY_ASSERTIONS,
        ];
    }
}
