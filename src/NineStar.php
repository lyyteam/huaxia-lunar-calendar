<?php
declare(strict_types=1);

namespace Lyyteam\HuaxiaLunar;

use Lyyteam\HuaxiaLunar\Util\LunarUtil;

/**
 * 九星
 */
class NineStar
{
  /**
   * 序号
   * @var int
   */
  private int $index;

  /**
   * 九数
   * @var list<string>
   */
  public static array $number = ['一', '二', '三', '四', '五', '六', '七', '八', '九'];

  /**
   * 七色
   * @var list<string>
   */
  public static array $color = ['白', '黑', '碧', '绿', '黄', '白', '赤', '白', '紫'];

  /**
   * 五行
   * @var list<string>
   */
  public static array $wu_xing = ['水', '土', '木', '木', '土', '金', '金', '土', '火'];

  /**
   * 后天八卦方位
   * @var list<string>
   */
  public static array $position = ['坎', '坤', '震', '巽', '中', '乾', '兑', '艮', '离'];

  /**
   * 北斗九星
   * @var list<string>
   */
  public static array $name_bei_dou = ['天枢', '天璇', '天玑', '天权', '玉衡', '开阳', '摇光', '洞明', '隐元'];

  /**
   * 玄空九星（玄空风水）
   * @var list<string>
   */
  public static array $name_xuan_kong = ['贪狼', '巨门', '禄存', '文曲', '廉贞', '武曲', '破军', '左辅', '右弼'];

  /**
   * 奇门九星（奇门遁甲，也称天盘九星）
   * @var list<string>
   */
  public static array $name_qi_men = ['天蓬', '天芮', '天冲', '天辅', '天禽', '天心', '天柱', '天任', '天英'];

  /**
   * 八门（奇门遁甲）
   * @var list<string>
   */
  public static array $ba_men_qi_men = ['休', '死', '伤', '杜', '', '开', '惊', '生', '景'];

  /**
   * 太乙九神（太乙神数）
   * @var list<string>
   */
  public static array $name_tai_yi = ['太乙', '摄提', '轩辕', '招摇', '天符', '青龙', '咸池', '太阴', '天乙'];

  /**
   * 太乙九神对应类型
   * @var list<string>
   */
  public static array $type_tai_yi = ['吉神', '凶神', '安神', '安神', '凶神', '吉神', '凶神', '吉神', '吉神'];

  /**
   * 太乙九神歌诀（太乙神数）
   * @var list<string>
   */
  public static array $song_tai_yi = ['门中太乙明，星官号贪狼，赌彩财喜旺，婚姻大吉昌，出入无阻挡，参谒见贤良，此行三五里，黑衣别阴阳。', '门前见摄提，百事必忧疑，相生犹自可，相克祸必临，死门并相会，老妇哭悲啼，求谋并吉事，尽皆不相宜，只可藏隐遁，若动伤身疾。', '出入会轩辕，凡事必缠牵，相生全不美，相克更忧煎，远行多不利，博彩尽输钱，九天玄女法，句句不虚言。', '招摇号木星，当之事莫行，相克行人阻，阴人口舌迎，梦寐多惊惧，屋响斧自鸣，阴阳消息理，万法弗违情。', '五鬼为天符，当门阴女谋，相克无好事，行路阻中途，走失难寻觅，道逢有尼姑，此星当门值，万事有灾除。', '神光跃青龙，财气喜重重，投入有酒食，赌彩最兴隆，更逢相生旺，休言克破凶，见贵安营寨，万事总吉同。', '吾将为咸池，当之尽不宜，出入多不利，相克有灾情，赌彩全输尽，求财空手回，仙人真妙语，愚人莫与知，动用虚惊退，反复逆风吹。', '坐临太阴星，百祸不相侵，求谋悉成就，知交有觅寻，回风归来路，恐有殃伏起，密语中记取，慎乎莫轻行。', '迎来天乙星，相逢百事兴，运用和合庆，茶酒喜相迎，求谋并嫁娶，好合有天成，祸福如神验，吉凶甚分明。'];

  /**
   * 吉凶（玄空风水）
   * @var list<string>
   */
  public static array $luck_xuan_kong = ['吉', '凶', '凶', '吉', '凶', '吉', '凶', '吉', '吉'];

  /**
   * 吉凶（奇门遁甲）
   * @var list<string>
   */
  public static array $luck_qi_men = ['大凶', '大凶', '小吉', '大吉', '大吉', '大吉', '小凶', '小吉', '小凶'];

  /**
   * 阴阳（奇门遁甲）
   * @var list<string>
   */
  public static array $yin_yang_qi_men = ['阳', '阴', '阳', '阳', '阳', '阴', '阴', '阳', '阴'];

    /**
   * 构造实例并初始化内部状态
   * @param int $index 序数索引
   */
  public function __construct(int $index)
  {
    $this->index = $index;
  }
  /**
   * fromIndex()
   * @param int $index 序数索引
   * @return mixed
   */
  public static function fromIndex(int $index): self {
    return new NineStar($index);
  }

  /**
 * 获取九数
 * @return string 九数
 */
    public function getNumber(): string {
    return NineStar::$number[$this->index];
  }

  /**
 * 获取七色
 * @return string 七色
 */
    public function getColor(): string {
    return NineStar::$color[$this->index];
  }

  /**
 * 获取五行
 * @return string 五行
 */
    public function getWuXing(): string {
    return NineStar::$wu_xing[$this->index];
  }

  /**
 * 获取方位
 * @return string 方位
 */
    public function getPosition(): string {
    return NineStar::$position[$this->index];
  }

  /**
 * 获取方位描述
 * @return string 方位描述
 */
    public function getPositionDesc(): string
    {
        return LunarUtil::$position_desc[$this->getPosition()];
    }

  /**
 * 获取玄空九星名称
 * @return string 玄空九星名称
 */
    public function getNameInXuanKong(): string {
    return NineStar::$name_xuan_kong[$this->index];
  }

  /**
 * 获取北斗九星名称
 * @return string 北斗九星名称
 */
    public function getNameInBeiDou(): string {
    return NineStar::$name_bei_dou[$this->index];
  }

  /**
 * 获取奇门九星名称
 * @return string 奇门九星名称
 */
    public function getNameInQiMen(): string {
    return NineStar::$name_qi_men[$this->index];
  }

  /**
 * 获取太乙九神名称
 * @return string 太乙九神名称
 */
    public function getNameInTaiYi(): string {
    return NineStar::$name_tai_yi[$this->index];
  }

  /**
 * 获取奇门九星吉凶
 * @return string 大吉/小吉/大凶/小凶
 */
    public function getLuckInQiMen(): string {
    return NineStar::$luck_qi_men[$this->index];
  }

  /**
 * 获取玄空九星吉凶
 * @return string 吉/凶
 */
    public function getLuckInXuanKong(): string {
    return NineStar::$luck_xuan_kong[$this->index];
  }

  /**
 * 获取奇门九星阴阳
 * @return string 阴/阳
 */
    public function getYinYangInQiMen(): string {
    return NineStar::$yin_yang_qi_men[$this->index];
  }

  /**
 * 获取太乙九神类型
 * @return string 吉神/凶神/安神
 */
    public function getTypeInTaiYi(): string {
    return NineStar::$type_tai_yi[$this->index];
  }

  /**
 * 获取八门（奇门遁甲）
 * @return string 八门
 */
    public function getBaMenInQiMen(): string {
    return NineStar::$ba_men_qi_men[$this->index];
  }

  /**
 * 获取太乙九神歌诀
 * @return string 太乙九神歌诀
 */
    public function getSongInTaiYi(): string {
    return NineStar::$song_tai_yi[$this->index];
  }

  /**
 * 获取九星序号，从0开始
 * @return int 序号
 */
    public function getIndex(): int {
    return $this->index;
  }
  /**
   * toString()
   * @return string
   */
  
  public function toString(): string
  {
    return $this->getNumber() . $this->getColor() . $this->getWuXing() . $this->getNameInBeiDou();
  }
  /**
   * __toString()
   * @return string
   */
  
  public function __toString(): string
  {
    return $this->toString();
  }
  /**
   * toFullString()
   * @return string
   */
  
  public function toFullString(): string
  {
    $s = $this->getNumber();
    $s .= $this->getColor();
    $s .= $this->getWuXing();
    $s .= ' ';
    $s .= $this->getPosition();
    $s .= '(';
    $s .= $this->getPositionDesc();
    $s .= ') ';
    $s .= $this->getNameInBeiDou();
    $s .= ' 玄空[';
    $s .= $this->getNameInXuanKong();
    $s .= ' ';
    $s .= $this->getLuckInXuanKong();
    $s .= '] 奇门[';
    $s .= $this->getNameInQiMen();
    $s .= ' ';
    $s .= $this->getLuckInQiMen();
    if (strlen($this->getBaMenInQiMen()) > 0) {
      $s .= ' ';
      $s .= $this->getBaMenInQiMen();
      $s .= '门';
    }
    $s .= ' ';
    $s .= $this->getYinYangInQiMen();
    $s .= '] 太乙[';
    $s .= $this->getNameInTaiYi();
    $s .= ' ';
    $s .= $this->getTypeInTaiYi();
    $s .= ']';
    return $s;
  }

}
