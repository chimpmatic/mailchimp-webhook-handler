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

namespace Chimpmatic\WebhookHandler\Tests;

use Chimpmatic\WebhookHandler\WebhookEvent;
use Chimpmatic\WebhookHandler\WebhookPayload;
use PHPUnit\Framework\TestCase;

final class WebhookPayloadTest extends TestCase
{
    public function testIsSubscribe(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Subscribe,
            firedAt: '2026-03-16 21:00:00',
            email: 'user@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: [],
        );

        $this->assertTrue($payload->isSubscribe());
        $this->assertFalse($payload->isUnsubscribe());
        $this->assertFalse($payload->isProfileUpdate());
        $this->assertFalse($payload->isEmailChanged());
        $this->assertFalse($payload->isCleaned());
    }

    public function testIsUnsubscribe(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Unsubscribe,
            firedAt: '2026-03-16 21:00:00',
            email: 'user@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: ['action' => 'unsub'],
        );

        $this->assertTrue($payload->isUnsubscribe());
        $this->assertSame('unsub', $payload->getReason());
    }

    public function testEmailChangedPayload(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::EmailChanged,
            firedAt: '2026-03-16 21:00:00',
            email: 'new@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: ['old_email' => 'old@example.com', 'new_email' => 'new@example.com'],
        );

        $this->assertTrue($payload->isEmailChanged());
        $this->assertSame('old@example.com', $payload->getOldEmail());
        $this->assertSame('new@example.com', $payload->getNewEmail());
    }

    public function testCleanedWithReason(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Cleaned,
            firedAt: '2026-03-16 21:00:00',
            email: 'bounced@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: ['reason' => 'hard'],
        );

        $this->assertTrue($payload->isCleaned());
        $this->assertSame('hard', $payload->getReason());
    }

    public function testGetMergeField(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Subscribe,
            firedAt: '2026-03-16 21:00:00',
            email: 'user@example.com',
            audienceId: 'abc123',
            mergeFields: ['FNAME' => 'John', 'LNAME' => 'Doe'],
            data: [],
        );

        $this->assertSame('John', $payload->getMergeField('FNAME'));
        $this->assertSame('John', $payload->getMergeField('fname'));
        $this->assertSame('Doe', $payload->getMergeField('LNAME'));
        $this->assertNull($payload->getMergeField('PHONE'));
    }

    public function testGetSummary(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Subscribe,
            firedAt: '2026-03-16 21:00:00',
            email: 'user@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: [],
        );

        $this->assertSame(
            '[2026-03-16 21:00:00] subscribe — user@example.com (audience: abc123)',
            $payload->getSummary(),
        );
    }

    public function testGetOldEmailReturnsNullWhenMissing(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Subscribe,
            firedAt: '',
            email: 'user@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: [],
        );

        $this->assertNull($payload->getOldEmail());
        $this->assertNull($payload->getNewEmail());
    }

    public function testGetReasonReturnsNullWhenMissing(): void
    {
        $payload = new WebhookPayload(
            event: WebhookEvent::Subscribe,
            firedAt: '',
            email: 'user@example.com',
            audienceId: 'abc123',
            mergeFields: [],
            data: [],
        );

        $this->assertNull($payload->getReason());
    }
}
