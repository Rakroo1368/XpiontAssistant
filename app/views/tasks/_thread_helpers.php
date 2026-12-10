<?php
/** Shared helpers for the chat-style task conversation (detail page + creator recipient-status page). */
if (!function_exists('task_thread_h')) {
    function task_thread_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('task_thread_build_messages')) {
    /** Returns [recipientId => chronologically ordered messages] from taskDetail() data (responses from both sides + legacy comments). */
    function task_thread_build_messages(array $detail): array
    {
        $creatorId = (int)($detail['task']['creator_user_id'] ?? 0);
        $messages = [];
        foreach ($detail['responses'] as $response) {
            $rid = (int)$response['task_recipient_id'];
            $side = $response['author_side'] ?? 'recipient';
            $messages[$rid][] = [
                'type' => 'response', 'id' => (int)$response['id'], 'side' => $side,
                'author_id' => (int)$response['submitted_by'], 'author' => $response['submitter_name'],
                'at' => $response['created_at'], 'kind' => $side === 'recipient' ? ($response['response_kind'] ?? 'report') : '',
                'text' => (string)($response['response_text'] ?? ''), 'events' => $response['events'] ?? [], 'row' => $response,
            ];
            foreach (($response['comments'] ?? []) as $legacyComment) {
                $messages[$rid][] = [
                    'type' => 'legacy', 'id' => (int)$legacyComment['id'],
                    'side' => ((int)$legacyComment['author_user_id'] === $creatorId) ? 'creator' : 'recipient',
                    'author_id' => (int)$legacyComment['author_user_id'], 'author' => $legacyComment['author_name'],
                    'at' => $legacyComment['created_at'], 'kind' => '', 'text' => (string)$legacyComment['comment_text'], 'events' => [], 'row' => null,
                ];
            }
        }
        foreach ($messages as &$list) {
            usort($list, static fn($x, $y) => strcmp($x['at'], $y['at']) ?: strcmp($x['type'], $y['type']) ?: ($x['id'] <=> $y['id']));
        }
        unset($list);
        return $messages;
    }
}
