<?php

declare(strict_types=1);

namespace app\wechat_patient\services;

use app\models\BwsSession;
use app\models\SummaryCard;
use yii\db\Exception;

/**
 * 诊室决策摘要卡：生成即存快照；扫码授权 / 医生只读查看 / 撤销
 */
class SummaryService
{
    public const SHARE_TTL = 600; // 授权码有效期 10 分钟（对应小程序二维码弹层倒计时）

    /** 保存新摘要卡（生成即存，复诊/重入时新插入，历史保留） */
    public function save(int $userId, array $content): SummaryCard
    {
        if (!$content) {
            throw new Exception('content 不能为空');
        }

        $card = new SummaryCard();
        $card->user_id = $userId;
        $card->content = $content;
        // 自动关联用户最新一次的 BWS 记录（追溯当时的价值观结论）
        $latestBws = (new BwsService())->getLatestByUserId($userId);
        $card->bws_id = $latestBws ? (int)$latestBws->bws_id : null;

        if (!$card->save()) {
            throw new Exception('摘要卡保存失败：' . json_encode($card->getFirstErrors(), JSON_UNESCAPED_UNICODE));
        }
        return $card;
    }

    /** 取用户最新一张摘要卡 */
    public function getLatestByUserId(int $userId): ?SummaryCard
    {
        return SummaryCard::find()
            ->where(['user_id' => $userId])
            ->orderBy(['card_id' => SORT_DESC])
            ->one();
    }

    /** 为最新一张卡生成/刷新授权码（10 分钟有效） */
    public function createShare(int $userId): array
    {
        $card = $this->getLatestByUserId($userId);
        if ($card === null) {
            throw new Exception('尚未生成摘要卡');
        }

        $card->share_code = strtoupper(bin2hex(random_bytes(4))); // 8 位大写授权码
        $card->share_expired_at = time() + self::SHARE_TTL;
        $card->revoked = 0;

        if (!$card->save()) {
            throw new Exception('授权码生成失败：' . json_encode($card->getFirstErrors(), JSON_UNESCAPED_UNICODE));
        }
        return [
            'card_id' => (int)$card->card_id,
            'share_code' => $card->share_code,
            'share_expired_at' => (int)$card->share_expired_at,
            'left_seconds' => self::SHARE_TTL,
        ];
    }

    /** 医生端：凭授权码查看卡片（校验有效性，记录扫码时间） */
    public function viewByCode(string $code): array
    {
        if ($code === '') {
            throw new Exception('缺少授权码');
        }
        $card = SummaryCard::findOne(['share_code' => $code]);
        if ($card === null) {
            throw new Exception('授权码不存在');
        }
        if ((int)$card->revoked === 1) {
            throw new Exception('患者已撤销授权');
        }
        if ((int)$card->share_expired_at <= time()) {
            throw new Exception('授权码已过期，请患者重新生成');
        }

        $content = $card->getContentArr();

        // 记录首次扫码时间（幂等：已扫过不重复更新）
        if ((int)$card->scanned_at === 0) {
            $card->scanned_at = time();
            $card->save(false, ['scanned_at', 'updated_at']);
        }

        return [
            'card_id' => (int)$card->card_id,
            'content' => $content,
            'scanned_at' => (int)$card->scanned_at,
            'patient' => [
                'user_id' => (int)$card->user_id,
                'name' => (string)($content['name'] ?? ''),
                'sex' => (string)($content['sex'] ?? ''),
                'age' => (int)($content['age'] ?? 0),
            ],
        ];
    }
}
