<?php

namespace app\models\base;

use Yii;

/**
 * This is the model class for table "{{%bws_session}}".
 * （Gii 生成区等效版：重新用 Gii 生成 bws_session 时内容一致，勿手改业务逻辑）
 *
 * @property int $bws_id 澄清记录ID(PK，自增)
 * @property int $user_id 所属账号→user_account.user_id；一个用户可有多条(重做保留历史)
 * @property array $perm 随机映射数组(7元素)
 * @property array $rounds 7轮选择明细
 * @property array $weights 归一化权重数组(服务端重算)
 * @property array $top3 TOP3价值观名称数组(服务端重算)
 * @property string $version 澄清工具版本
 * @property int $created_at 提交时间(Unix秒)
 * @property int $updated_at 更新时间(Unix秒)
 */
class BwsSession extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%bws_session}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['version'], 'default', 'value' => 'v1'],
            [['updated_at'], 'default', 'value' => 0],
            [['user_id', 'perm', 'rounds', 'weights', 'top3'], 'required'],
            [['user_id', 'created_at', 'updated_at'], 'integer'],
            [['perm', 'rounds', 'weights', 'top3'], 'safe'],
            [['version'], 'string', 'max' => 16],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'bws_id' => 'Bws ID',
            'user_id' => 'User ID',
            'perm' => 'Perm',
            'rounds' => 'Rounds',
            'weights' => 'Weights',
            'top3' => 'Top3',
            'version' => 'Version',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }
}
