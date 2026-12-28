<?php

/** ارسال یک پیامک الگودار به یک شماره و ثبت آن در sms_messages. SmsFactory باید بارگذاری شده باشد. */
final class TemplateSmsSender
{
    public static function send(array $job): int
    {
        $template = fetch_one(
            'SELECT id, template_text FROM sms_templates WHERE id = ? AND is_active = 1',
            [(int) $job['template_id']]
        );
        $account = fetch_one('SELECT id FROM sms_panel_accounts WHERE id = ? AND is_active = 1', [(int) $job['sms_account_id']]);
        $data = buildBranchSmsTemplateVariables((int) $job['branch_id'], $job['phone']);
        if (!$template || !$account || !$data) {
            throw new RuntimeException('الگو، حساب پیامک یا شعبه در دسترس نیست.');
        }
        if (trim((string) ($job['full_name'] ?? '')) !== '') {
            $data['Name'] = $job['full_name'];
        }
        $gender = $job['gender'] ?? '';
        $data['Gender'] = $gender === 'نامشخص' ? '' : $gender;
        $text = parse_sms_template((string) $template['template_text'], $data);
        $accountId = (int) $account['id'];
        $panel = SmsFactory::get_active_panel($accountId);
        $sms = SmsFactory::create($accountId);

        $insert = execute_query(
            "INSERT INTO sms_messages (sender_user_id, receiver_number, panel_id, sms_account_id, template_id,
                customer_id, message_text, status, segments, sender_ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())",
            [$job['sender_user_id'] ?? null, $job['phone'], (int) ($panel['id'] ?? 0), $accountId, (int) $template['id'],
                $job['customer_id'] ?? null, $text, sms_segments($text), $job['source']],
            true
        );
        $messageId = (int) ($insert['last_id'] ?? 0);
        if ($messageId <= 0) {
            throw new RuntimeException('ثبت پیامک ناموفق بود.');
        }

        $result = $sms->sendOneToMany([$job['phone']], $text);
        if (($result['success'] ?? 0) != 1) {
            $error = (string) ($result['message'] ?? $result['code'] ?? 'GATEWAY_ERROR');
            update_sms_message_status($messageId, 'failed', is_array($result) ? $result : [], null, null, null, $error);
            throw new RuntimeException($error);
        }
        update_sms_message_status($messageId, 'sent', $result, $result['credit'] ?? null, $result['sms_ids'][0] ?? null);

        return $messageId;
    }
}
