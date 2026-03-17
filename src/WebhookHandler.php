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

final class WebhookHandler
{
    private string $secret;

    /** @var array<string, list<callable(WebhookPayload): void>> */
    private array $listeners = [];

    public function __construct(string $secret = '')
    {
        if (PHP_MAJOR_VERSION < 8 || (PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION < 5)) {
            trigger_error(
                sprintf(
                    'chimpmatic/mailchimp-webhook-handler requires PHP 8.5 or later. '
                    . 'You are running PHP %s. This library will not function on this version.',
                    PHP_VERSION
                ),
                E_USER_ERROR
            );
        }

        $this->secret = $secret;
    }

    /**
     * Register a listener for a specific webhook event.
     *
     * @param callable(WebhookPayload): void $callback
     */
    public function on(WebhookEvent $event, callable $callback): self
    {
        $this->listeners[$event->value][] = $callback;

        return $this;
    }

    /**
     * Register a listener for all webhook events.
     *
     * @param callable(WebhookPayload): void $callback
     */
    public function onAny(callable $callback): self
    {
        foreach (WebhookEvent::cases() as $event) {
            $this->on($event, $callback);
        }

        return $this;
    }

    /**
     * Parse a webhook request from POST data.
     *
     * Mailchimp sends webhooks as application/x-www-form-urlencoded POST with:
     * - type: the event type (subscribe, unsubscribe, profile, upemail, cleaned, campaign)
     * - fired_at: timestamp
     * - data[email]: subscriber email
     * - data[list_id]: audience ID
     * - data[merges][FNAME]: merge field values
     *
     * @param array<string, mixed> $postData Typically $_POST.
     */
    public function parse(array $postData): WebhookPayload
    {
        if ($postData === []) {
            throw new WebhookException('Empty webhook payload. Mailchimp webhooks use POST with form data.');
        }

        $type = $postData['type'] ?? null;

        if ($type === null || $type === '') {
            throw new WebhookException('Missing "type" field in webhook payload.');
        }

        $event = WebhookEvent::tryFrom($type);

        if ($event === null) {
            throw new WebhookException(
                sprintf('Unknown webhook event type: "%s". Expected one of: %s.',
                    $type,
                    implode(', ', array_map(fn(WebhookEvent $e) => $e->value, WebhookEvent::cases()))
                )
            );
        }

        $data = $postData['data'] ?? [];

        if (!is_array($data)) {
            throw new WebhookException('Invalid "data" field in webhook payload. Expected an array.');
        }

        $email = $this->extractEmail($event, $data);
        $audienceId = $data['list_id'] ?? '';
        $mergeFields = $this->extractMergeFields($data);
        $firedAt = $postData['fired_at'] ?? '';

        return new WebhookPayload(
            event: $event,
            firedAt: $firedAt,
            email: $email,
            audienceId: $audienceId,
            mergeFields: $mergeFields,
            data: $data,
        );
    }

    /**
     * Parse the webhook and dispatch to registered listeners.
     *
     * @param array<string, mixed> $postData Typically $_POST.
     */
    public function handle(array $postData): WebhookPayload
    {
        $payload = $this->parse($postData);

        $this->dispatch($payload);

        return $payload;
    }

    /**
     * Verify the webhook request using a shared secret.
     *
     * Mailchimp appends ?secret=YOUR_SECRET to the webhook URL.
     * This method validates that the provided secret matches.
     */
    public function verifySecret(string $providedSecret): bool
    {
        if ($this->secret === '') {
            throw new WebhookException(
                'No secret configured. Pass a secret to the WebhookHandler constructor.'
            );
        }

        return hash_equals($this->secret, $providedSecret);
    }

    /**
     * Handle a Mailchimp webhook GET request (validation ping).
     *
     * Mailchimp sends a GET request to verify the webhook URL is valid.
     * Your endpoint should respond with HTTP 200 and any body.
     * This method returns true so you can short-circuit your controller.
     */
    public function isValidationRequest(string $method): bool
    {
        return strtoupper($method) === 'GET';
    }

    private function dispatch(WebhookPayload $payload): void
    {
        $listeners = $this->listeners[$payload->event->value] ?? [];

        foreach ($listeners as $callback) {
            $callback($payload);
        }
    }

    private function extractEmail(WebhookEvent $event, array $data): string
    {
        if ($event === WebhookEvent::EmailChanged) {
            return $data['new_email'] ?? $data['old_email'] ?? '';
        }

        return $data['email'] ?? '';
    }

    /**
     * @return array<string, string>
     */
    private function extractMergeFields(array $data): array
    {
        $merges = $data['merges'] ?? [];

        if (!is_array($merges)) {
            return [];
        }

        $fields = [];
        foreach ($merges as $tag => $value) {
            if (is_string($value) && $value !== '') {
                $fields[strtoupper($tag)] = $value;
            }
        }

        return $fields;
    }
}
