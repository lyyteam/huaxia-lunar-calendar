# lyyteam/huaxia-lunar-calendar

面向 **PHP 8+** 的专业中国历法计算库。基于寿星天文历实现秒级节气，支持四柱八字、大运流年、真太阳时校正及法定假日查询，**零框架依赖、零第三方 Composer 依赖**，可嵌入 ThinkPHP、Laravel、Symfony 或任意 PHP 应用。

[![Tests](https://img.shields.io/github/actions/workflow/status/lyyteam/huaxia-lunar-calendar/tests.yml?branch=main&label=tests&logo=github)](https://github.com/lyyteam/huaxia-lunar-calendar/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.0-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/github/license/lyyteam/huaxia-lunar-calendar)](LICENSE)

## 特性

- **历法互转**：公历、农历、佛历、道历
- **节气精确**：寿星天文历 `ShouXingUtil`，交接时刻秒级
- **八字命理**：四柱 `EightChar`、大运 `Yun` / `DaYun`、流年 `LiuNian`、流月 `LiuYue`
- **流派支持**：晚子时 sect1/2、起运 sect1/2 可分离配置
- **真太阳时**：经度校正 + 同源均时差 + 1986–1991 夏令时
- **民俗辅助**：法定假日、三伏数九、星座、城市经度库
- **专业验证**：2424 项节气双锁、5600+ 属性断言、HKO 外部对照，详见 [ACCURACY.md](ACCURACY.md)

**源码仓库：** https://github.com/lyyteam/huaxia-lunar-calendar

## 安装

```bash
composer require lyyteam/huaxia-lunar-calendar:^1.0
```

尚未发布到 Packagist 时，可添加 VCS 仓库：

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/lyyteam/huaxia-lunar-calendar"
        }
    ],
    "require": {
        "lyyteam/huaxia-lunar-calendar": "^1.0"
    }
}
```

## 快速开始

```php
<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Lyyteam\HuaxiaLunar\Calendar;
use Lyyteam\HuaxiaLunar\Solar;

// 公历 → 农历
$solar = Calendar::solar(2025, 6, 11);
echo $solar->getLunar()->toString();

// 农历 → 公历（闰月用负数，如闰四月为 -4）
$lunar = Calendar::lunar(1986, 4, 21);
echo $lunar->getSolar()->toYmd();

// 四柱八字
$solar = Solar::fromYmdHms(2005, 12, 23, 8, 37, 0);
$eightChar = $solar->getLunar()->getEightChar();
echo $eightChar->getYear(), $eightChar->getMonth(), $eightChar->getDay(), $eightChar->getTime();
```

命名空间 `Lyyteam\HuaxiaLunar`，PSR-4 自动加载。

## 主要模块

| 模块 | 类 | 说明 |
|------|-----|------|
| 入口 | `Calendar` | 快捷创建公历/农历对象 |
| 公历 | `Solar`、`SolarYear`、`SolarMonth` 等 | 公历日期及推算 |
| 农历 | `Lunar`、`LunarYear`、`LunarMonth` | 农历转换与推算 |
| 八字 | `EightChar`、`Yun`、`DaYun`、`LiuNian` | 四柱、大运、流年流月 |
| 节气 | `JieQi` | 24 节气查询 |
| 工具 | `Util\ShouXingUtil`、`HolidayUtil`、`TrueSolarUtil` 等 | 天文历、假日、真太阳时 |

## 开发与测试

```bash
composer install
composer test
```

## 许可证

[MIT License](LICENSE)
