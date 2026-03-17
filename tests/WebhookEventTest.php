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
use PHPUnit\Framework\TestCase;

final class WebhookEventTest extends TestCase
{
    public function testSubscribeValue(): void
    {
        $this->assertSame('subscribe', WebhookEvent::Subscribe->value);
    }

    public function testUnsubscribeValue(): void
    {
        $this->assertSame('unsubscribe', WebhookEvent::Unsubscribe->value);
    }

    public function testProfileUpdateValue(): void
    {
        $this->assertSame('profile', WebhookEvent::ProfileUpdate->value);
    }

    public function testEmailChangedValue(): void
    {
        $this->assertSame('upemail', WebhookEvent::EmailChanged->value);
    }

    public function testCleanedValue(): void
    {
        $this->assertSame('cleaned', WebhookEvent::Cleaned->value);
    }

    public function testCampaignValue(): void
    {
        $this->assertSame('campaign', WebhookEvent::Campaign->value);
    }

    public function testFromString(): void
    {
        $this->assertSame(WebhookEvent::Subscribe, WebhookEvent::from('subscribe'));
        $this->assertSame(WebhookEvent::Cleaned, WebhookEvent::from('cleaned'));
    }

    public function testTryFromInvalidReturnsNull(): void
    {
        $this->assertNull(WebhookEvent::tryFrom('nonexistent'));
    }

    public function testFromInvalidThrows(): void
    {
        $this->expectException(\ValueError::class);

        WebhookEvent::from('invalid');
    }

    public function testAllCasesCount(): void
    {
        $this->assertCount(6, WebhookEvent::cases());
    }
}
