<?php

namespace app\models\base;

use Yii;

/**
 * This is the model class for table "{{%summary_card}}".
 * （Gii 生成区等效版：重新用 Gii 生成 summary_card 时内容一致，勿手改业务逻辑）
 *
 * @property int $card_id 摘要卡ID(PK，自增)
 * @property int $user_id 所属患者→user_account.user_id
 * @property array $content 卡片完整快照(JSON)
 * @property int|null $bws_id 生成时引用的BWS记录→bws_session.bws_id
 * @property string $share_code 医生扫码授权码；空=未开启分享
 * @property int $share_expired_at 授权码过期时间(Unix秒)；0=未设置
 * @property int $scanned_at 医生扫码查看时间；0=未查看
 * @property int $revoked 撤销授权：0否/1是
 * @property int $created_at 生成时间(Unix秒)
 * @property int $updated_at 更新时间(Unix秒)
 */
class SummaryCard extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%summary_card}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['updated_at'], 'default', 'value' => 0],
            [['scanned_at'], 'default', 'value' => 0],
            [['revoked'], 'default', 'value' => 0],
            [['user_id', 'content'], 'required'],
            [['user_id', 'bws_id', 'share_expired_at', 'scanned_at', 'revoked', 'created_at', 'updated_at'], 'integer'],
            [['content'], 'safe'],
            [['share_code'], 'string', 'max' => 32],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'card_id' => 'Card ID',
            'user_id' => 'User ID',
            'content' => 'Content',
            'bws_id' => 'Bws ID',
            'share_code' => 'Share Code',
            'share_expired_at' => 'Share Expired At',
            'scanned_at' => 'Scanned At',
            'revoked' => 'Revoked',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }
}
