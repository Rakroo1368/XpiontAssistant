<?php

interface SmsProviderInterface
{
    public function getCredit(): array;

    public function sendOneToMany(array $to, string $message, ?string $sendTime = null): array;

    public function sendManyToMany(array $pairs): array;

    public function getDeliveryStatus(array $messageIds): array;

    public function supportsScheduledSend(): bool;
}
