<?php

declare(strict_types=1);

namespace app\models;

use app\models\base\BwsSession as BaseBwsSession;

/**
 * 价值观澄清记录（业务类）
 * Gii 生成基类：app\models\base\BwsSession（生成区，勿手改）
 *
 * @property UserAccount $user
 */
class BwsSession extends BaseBwsSession
{
    /**
     * {@inheritdoc}
     */
    public static function primaryKey()
    {
        return ['bws_id'];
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

    /** 所属用户 */
    public function getUser()
    {
        return $this->hasOne(UserAccount::class, ['user_id' => 'user_id']);
    }

    /** JSON 列防御性解码：读取后统一为数组 */
    public function getListAttr(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }
}
