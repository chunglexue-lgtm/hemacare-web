<?php

declare(strict_types=1);

namespace app\wechat_patient\controllers;

use app\models\BwsSession;
use app\wechat_patient\helpers\ApiResponse;
use app\wechat_patient\services\BwsService;
use Yii;

/**
 * 价值观澄清（BWS）：GET 读取最新一条 / POST 提交（需 X-Api-Token）
 */
class BwsController extends ApiController
{
    /** GET /wechat_patient/bws —— 取当前用户最新一次澄清（换设备恢复用） */
    public function actionIndex()
    {
        $session = (new BwsService())->getLatestByUserId((int)$this->currentUser->user_id);
        return ApiResponse::ok(['bws' => $session === null ? null : $this->formatBws($session)]);
    }

    /** POST /wechat_patient/bws —— 澄清完毕提交（perm + rounds，weights/top3 服务端重算） */
    public function actionSave()
    {
        try {
            $session = (new BwsService())->save(
                (int)$this->currentUser->user_id,
                Yii::$app->request->post()
            );
            return ApiResponse::ok(['bws' => $this->formatBws($session)], '提交成功');
        } catch (\Throwable $e) {
            Yii::error('BWS 提交失败：' . $e->getMessage(), __METHOD__);
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /** 输出字段与小程序端 cogoal_bws 存储结构一致（perm/rounds/top3） */
    private function formatBws(BwsSession $session): array
    {
        return [
            'bws_id' => (int)$session->bws_id,
            'perm' => $session->getListAttr($session->perm),
            'rounds' => $session->getListAttr($session->rounds),
            'weights' => $session->getListAttr($session->weights),
            'top3' => $session->getListAttr($session->top3),
            'version' => $session->version,
            'updated_at' => (int)$session->updated_at,
        ];
    }
}
