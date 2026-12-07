<?php

declare(strict_types=1);

namespace app\wechat_patient\controllers;

use app\models\SummaryCard;
use app\wechat_patient\helpers\ApiResponse;
use app\wechat_patient\services\SummaryService;
use Yii;

/**
 * 诊室决策摘要卡（患者端）：
 *   POST /wechat_patient/summary        生成即存
 *   GET  /wechat_patient/summary/latest 取最新一张
 *   POST /wechat_patient/summary/share  生成/刷新授权码（10分钟）
 *   GET  /wechat_patient/summary/view   医生扫码只读查看（无需患者token）
 */
class SummaryController extends ApiController
{
    /** view 是医生扫码入口，不放行鉴权（靠 share_code 授权） */
    public $authExcept = ['view'];

    /** POST /wechat_patient/summary */
    public function actionSave()
    {
        try {
            $card = (new SummaryService())->save(
                (int)$this->currentUser->user_id,
                Yii::$app->request->post('content', [])
            );
            return ApiResponse::ok(['summary' => $this->formatCard($card)], '摘要卡已保存');
        } catch (\Throwable $e) {
            Yii::error('摘要卡保存失败：' . $e->getMessage(), __METHOD__);
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /** GET /wechat_patient/summary/latest */
    public function actionLatest()
    {
        $card = (new SummaryService())->getLatestByUserId((int)$this->currentUser->user_id);
        return ApiResponse::ok(['summary' => $card === null ? null : $this->formatCard($card)]);
    }

    /** POST /wechat_patient/summary/share —— 生成/刷新 10 分钟授权码 */
    public function actionShare()
    {
        try {
            $share = (new SummaryService())->createShare((int)$this->currentUser->user_id);
            return ApiResponse::ok($share, '授权码已生成');
        } catch (\Throwable $e) {
            Yii::error('授权码生成失败：' . $e->getMessage(), __METHOD__);
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /** GET /wechat_patient/summary/view?code=XXXX —— 医生扫码只读查看 */
    public function actionView()
    {
        try {
            $code = (string)Yii::$app->request->get('code', '');
            $view = (new SummaryService())->viewByCode($code);
            return ApiResponse::ok($view, 'ok');
        } catch (\Throwable $e) {
            return ApiResponse::error(403, $e->getMessage());
        }
    }

    private function formatCard(SummaryCard $card): array
    {
        return [
            'card_id' => (int)$card->card_id,
            'content' => $card->getContentArr(),
            'bws_id' => $card->bws_id === null ? null : (int)$card->bws_id,
            'share_code' => $card->share_code,
            'share_expired_at' => (int)$card->share_expired_at,
            'scanned_at' => (int)$card->scanned_at,
            'revoked' => (int)$card->revoked,
            'updated_at' => (int)$card->updated_at,
        ];
    }
}
