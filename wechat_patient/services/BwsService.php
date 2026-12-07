<?php

declare(strict_types=1);

namespace app\wechat_patient\services;

use app\models\BwsSession;
use yii\db\Exception;

/**
 * 价值观澄清（BWS）：校验提交数据，weights/top3 服务端重算（不信任前端）
 */
class BwsService
{
    /** 价值观编号字典（下标 = 编号） */
    public const ATTR_NAMES = [
        '延长生命',
        '生活质量',
        '生活自理',
        '治疗地点(在家/住院)',
        '思维清晰',
        '治疗反应',
        '风险/副作用可控',
    ];

    public const ROUNDS_COUNT = 7;

    /** 取用户最新一次澄清（重做保留历史，最新为当前结果） */
    public function getLatestByUserId(int $userId): ?BwsSession
    {
        return BwsSession::find()
            ->where(['user_id' => $userId])
            ->orderBy(['bws_id' => SORT_DESC])
            ->one();
    }

    /**
     * 提交澄清结果（每次完成新增一条，保留历史）
     *
     * @param array $data {perm:[7], rounds:[{r,best,worst}×7], version?}
     * @throws Exception 校验失败或保存失败
     */
    public function save(int $userId, array $data): BwsSession
    {
        $perm = $this->validatePerm($data['perm'] ?? null);
        $rounds = $this->validateRounds($data['rounds'] ?? null);

        // 服务端重算得分 → 归一化权重 → TOP3
        [$weights, $top3] = $this->computeResult($rounds);

        $session = new BwsSession();
        $session->user_id = $userId;
        $session->perm = $perm;
        $session->rounds = $rounds;
        $session->weights = $weights;
        $session->top3 = $top3;
        $session->version = (string)($data['version'] ?? 'v1');

        if (!$session->save()) {
            throw new Exception('BWS 保存失败：' . json_encode($session->getFirstErrors(), JSON_UNESCAPED_UNICODE));
        }
        return $session;
    }

    /** 校验随机映射：必须是 0-6 的排列 */
    private function validatePerm(mixed $perm): array
    {
        if (!is_array($perm) || count($perm) !== self::ROUNDS_COUNT) {
            throw new Exception('perm 必须是 7 元素数组');
        }
        $perm = array_map('intval', array_values($perm));
        $sorted = $perm;
        sort($sorted);
        if ($sorted !== range(0, 6)) {
            throw new Exception('perm 必须是 0-6 的排列');
        }
        return $perm;
    }

    /** 校验 7 轮明细：恰好 7 轮，best/worst 为 0-6 且不相等 */
    private function validateRounds(mixed $rounds): array
    {
        if (!is_array($rounds) || count($rounds) !== self::ROUNDS_COUNT) {
            throw new Exception('rounds 必须是 7 轮明细数组');
        }
        $result = [];
        foreach (array_values($rounds) as $i => $r) {
            if (!is_array($r) || !isset($r['best']) || !isset($r['worst'])) {
                throw new Exception('第 ' . ($i + 1) . ' 轮缺少 best/worst');
            }
            $best = (int)$r['best'];
            $worst = (int)$r['worst'];
            if ($best < 0 || $best > 6 || $worst < 0 || $worst > 6) {
                throw new Exception('第 ' . ($i + 1) . ' 轮编号超出 0-6 范围');
            }
            if ($best === $worst) {
                throw new Exception('第 ' . ($i + 1) . ' 轮 best 与 worst 不能相同');
            }
            $result[] = [
                'r' => (int)($r['r'] ?? $i + 1),
                'best' => $best,
                'worst' => $worst,
            ];
        }
        return $result;
    }

    /** 由 7 轮明细重算：得分(+1/-1) → 归一化 0~100 → TOP3 名称 */
    private function computeResult(array $rounds): array
    {
        $scores = array_fill(0, 7, 0);
        foreach ($rounds as $r) {
            $scores[$r['best']] += 1;
            $scores[$r['worst']] -= 1;
        }
        $max = max($scores);
        $min = min($scores);
        $span = ($max - $min) ?: 1;

        $weights = [];
        foreach ($scores as $i => $s) {
            $weights[$i] = (int)round(($s - $min) / $span * 100);
        }

        // 按权重降序取前三（同分按编号升序，保证结果稳定可复现）
        $order = range(0, 6);
        usort($order, function ($a, $b) use ($weights) {
            return $weights[$b] <=> $weights[$a] ?: $a <=> $b;
        });
        $top3 = array_map(fn($i) => self::ATTR_NAMES[$i], array_slice($order, 0, 3));

        return [$weights, $top3];
    }
}
