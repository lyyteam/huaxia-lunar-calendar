# Changelog

## 1.0.0 — 2026-06-11

### 特性

- Composer 包 `lyyteam/huaxia-lunar-calendar`，命名空间 `Lyyteam\HuaxiaLunar`
- 公历 / 农历 / 佛历 / 道历互转
- 寿星天文历节气（秒级）、八字四柱、大运流年流月
- 晚子时 sect1/2、起运 sect1/2 分离
- 真太阳时：经度 + 同源均时差 + 1986–1991 夏令时
- 城市经度库、HKO 节气 XML 客户端

### 验证

- 1950–2050 全 24 节气双锁（2424 项）
- HKO 2019–2026 外部对照 + 秒级锚点
- 5600+ 属性断言、500+120 组快照回归

详见 [ACCURACY.md](ACCURACY.md)。
