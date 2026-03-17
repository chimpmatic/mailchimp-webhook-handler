<?php

/**
 * Mailchimp Webhook Handler
 *
 * @package   Chimpmatic\WebhookHandler
 * @author    Chimpmatic <hello@chimpmatic.com>
 * @copyright 2026 Chimpmatic
 * @license   MIT
 * @link      https://chimpmatic.com
 */

declare(strict_types=1);

namespace Chimpmatic\WebhookHandler;

final readonly class WebhookPayload
{
    /**
     * @param array<string, mixed> $data    The parsed webhook data.
     * @param array<string, string> $mergeFields Merge field values from the payload.
     */
    public function __construct(
        public WebhookEvent $event,
        public string $firedAt,
        public string $email,
        public string $audienceId,
        public array $mergeFields,
        public array $data,
    ) {}

    public function isSubscribe(): bool
    {
        return $this->event === WebhookEvent::Subscribe;
    }

    public function isUnsubscribe(): bool
    {
        return $this->event === WebhookEvent::Unsubscribe;
    }

    public function isProfileUpdate(): bool
    {
        return $this->event === WebhookEvent::ProfileUpdate;
    }

    public function isEmailChanged(): bool
    {
        return $this->event === WebhookEvent::EmailChanged;
    }

    public function isCleaned(): bool
    {
        return $this->event === WebhookEvent::Cleaned;
    }

    /**
     * Get the old email address (only available for upemail events).
     */
    public function getOldEmail(): ?string
    {
        return $this->data['old_email'] ?? null;
    }

    /**
     * Get the new email address (only available for upemail events).
     */
    public function getNewEmail(): ?string
    {
        return $this->data['new_email'] ?? null;
    }

    /**
     * Get the reason for unsubscribe or cleaned events.
     */
    public function getReason(): ?string
    {
        return $this->data['reason'] ?? $this->data['action'] ?? null;
    }

    /**
     * Get a specific merge field value.
     */
    public function getMergeField(string $tag): ?string
    {
        $tag = strtoupper($tag);

        return $this->mergeFields[$tag] ?? null;
    }

    public function getSummary(): string
    {
        return sprintf(
            '[%s] %s — %s (audience: %s)',
            $this->firedAt,
            $this->event->value,
            $this->email,
            $this->audienceId,
        );
    }
}
