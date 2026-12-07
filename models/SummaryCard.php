<?php

declare(strict_types=1);

namespace app\models;

use app\models\base\SummaryCard as BaseSummaryCard;

/**
 * 诊室决策摘要卡（业务类）
 * Gii 生成基类：app\models\base\SummaryCard（生成区，勿手改）
 *
 * @property UserAccount $user
 */
class SummaryCard extends BaseSummaryCard
{
    /**
     * {@inheritdoc}
     */
    public static function primaryKey()
    {
        return ['card_id'];
    }

    /**
     * 自动填充 created_at / updated_at（Unix 秒级时间戳）
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            \yii\behaviors\TimestampBehavior::class => [
                'class' => \yii\behaviors\TimestampBehavior::class,
            ],
        ]);
    }

    /** 所属患者 */
    public function getUser()
    {
        return $this->hasOne(UserAccount::class, ['user_id' => 'user_id']);
    }

    /** JSON 列防御性解码：读取后统一为数组 */
    public function getContentArr(): array
    {
        $value = $this->content;
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    /** 授权是否有效（未撤销且未过期） */
    public function isShareValid(): bool
    {
        return $this->share_code !== ''
            && (int)$this->revoked === 0
            && (int)$this->share_expired_at > time();
    }
}
