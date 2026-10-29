<?php

interface BulkSmsProviderInterface
{
    /**
     * Sends one bulk dispatch using a provider-specific transport.
     * The result must preserve provider identifiers as strings.
     */
    public function send(array $recipients, string $message, string $sender, array $options = []): array;

    /** Returns provider-specific summary for a provider bulk identifier. */
    public function getBulkSummary(string $bulkId): array;

    /** Returns one page of recipient-level results. */
    public function getBulkRecipients(string $bulkId, int $page = 1, int $perPage = 100): array;

    /** Returns recipient delivery states keyed by the original provider reference string. */
    public function getDeliveryStates(array $references): array;

    public function maxRecipientsPerRequest(): int;
}
