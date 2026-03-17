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
use Chimpmatic\WebhookHandler\WebhookException;
use Chimpmatic\WebhookHandler\WebhookHandler;
use Chimpmatic\WebhookHandler\WebhookPayload;
use PHPUnit\Framework\TestCase;

final class WebhookHandlerTest extends TestCase
{
    private function subscribePayload(): array
    {
        return [
            'type' => 'subscribe',
            'fired_at' => '2026-03-16 21:00:00',
            'data' => [
                'email' => 'john@example.com',
                'list_id' => 'abc123def4',
                'merges' => [
                    'FNAME' => 'John',
                    'LNAME' => 'Doe',
                    'EMAIL' => 'john@example.com',
                ],
            ],
        ];
    }

    private function unsubscribePayload(): array
    {
        return [
            'type' => 'unsubscribe',
            'fired_at' => '2026-03-16 21:30:00',
            'data' => [
                'email' => 'jane@example.com',
                'list_id' => 'abc123def4',
                'action' => 'unsub',
                'reason' => 'manual',
                'merges' => [],
            ],
        ];
    }

    private function upemailPayload(): array
    {
        return [
            'type' => 'upemail',
            'fired_at' => '2026-03-16 22:00:00',
            'data' => [
                'list_id' => 'abc123def4',
                'old_email' => 'old@example.com',
                'new_email' => 'new@example.com',
            ],
        ];
    }

    private function cleanedPayload(): array
    {
        return [
            'type' => 'cleaned',
            'fired_at' => '2026-03-16 22:30:00',
            'data' => [
                'email' => 'bounced@example.com',
                'list_id' => 'abc123def4',
                'reason' => 'hard',
            ],
        ];
    }

    public function testParseSubscribeEvent(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse($this->subscribePayload());

        $this->assertSame(WebhookEvent::Subscribe, $payload->event);
        $this->assertSame('john@example.com', $payload->email);
        $this->assertSame('abc123def4', $payload->audienceId);
        $this->assertSame('2026-03-16 21:00:00', $payload->firedAt);
        $this->assertTrue($payload->isSubscribe());
    }

    public function testParseExtractsMergeFields(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse($this->subscribePayload());

        $this->assertSame('John', $payload->getMergeField('FNAME'));
        $this->assertSame('Doe', $payload->getMergeField('LNAME'));
        $this->assertSame('john@example.com', $payload->getMergeField('EMAIL'));
    }

    public function testParseUnsubscribeEvent(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse($this->unsubscribePayload());

        $this->assertTrue($payload->isUnsubscribe());
        $this->assertSame('jane@example.com', $payload->email);
        $this->assertSame('manual', $payload->getReason());
    }

    public function testParseEmailChangedEvent(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse($this->upemailPayload());

        $this->assertTrue($payload->isEmailChanged());
        $this->assertSame('new@example.com', $payload->email);
        $this->assertSame('old@example.com', $payload->getOldEmail());
        $this->assertSame('new@example.com', $payload->getNewEmail());
    }

    public function testParseCleanedEvent(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse($this->cleanedPayload());

        $this->assertTrue($payload->isCleaned());
        $this->assertSame('bounced@example.com', $payload->email);
        $this->assertSame('hard', $payload->getReason());
    }

    public function testRejectsEmptyPayload(): void
    {
        $handler = new WebhookHandler();

        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Empty webhook payload');

        $handler->parse([]);
    }

    public function testRejectsMissingType(): void
    {
        $handler = new WebhookHandler();

        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Missing "type" field');

        $handler->parse(['data' => ['email' => 'a@b.com']]);
    }

    public function testRejectsUnknownType(): void
    {
        $handler = new WebhookHandler();

        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Unknown webhook event type: "foobar"');

        $handler->parse(['type' => 'foobar', 'data' => []]);
    }

    public function testRejectsInvalidDataField(): void
    {
        $handler = new WebhookHandler();

        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Invalid "data" field');

        $handler->parse(['type' => 'subscribe', 'data' => 'not-an-array']);
    }

    public function testHandleDispatchesToListener(): void
    {
        $handler = new WebhookHandler();
        $received = null;

        $handler->on(WebhookEvent::Subscribe, function (WebhookPayload $payload) use (&$received): void {
            $received = $payload;
        });

        $handler->handle($this->subscribePayload());

        $this->assertNotNull($received);
        $this->assertSame('john@example.com', $received->email);
    }

    public function testHandleDoesNotDispatchToWrongListener(): void
    {
        $handler = new WebhookHandler();
        $called = false;

        $handler->on(WebhookEvent::Unsubscribe, function () use (&$called): void {
            $called = true;
        });

        $handler->handle($this->subscribePayload());

        $this->assertFalse($called);
    }

    public function testOnAnyReceivesAllEvents(): void
    {
        $handler = new WebhookHandler();
        $events = [];

        $handler->onAny(function (WebhookPayload $payload) use (&$events): void {
            $events[] = $payload->event->value;
        });

        $handler->handle($this->subscribePayload());
        $handler->handle($this->unsubscribePayload());
        $handler->handle($this->cleanedPayload());

        $this->assertSame(['subscribe', 'unsubscribe', 'cleaned'], $events);
    }

    public function testMultipleListenersForSameEvent(): void
    {
        $handler = new WebhookHandler();
        $count = 0;

        $handler->on(WebhookEvent::Subscribe, function () use (&$count): void {
            $count++;
        });

        $handler->on(WebhookEvent::Subscribe, function () use (&$count): void {
            $count++;
        });

        $handler->handle($this->subscribePayload());

        $this->assertSame(2, $count);
    }

    public function testFluentInterface(): void
    {
        $handler = new WebhookHandler();

        $result = $handler
            ->on(WebhookEvent::Subscribe, function (): void {})
            ->on(WebhookEvent::Unsubscribe, function (): void {})
            ->onAny(function (): void {});

        $this->assertInstanceOf(WebhookHandler::class, $result);
    }

    public function testVerifySecretWithValidSecret(): void
    {
        $handler = new WebhookHandler('my-webhook-secret');

        $this->assertTrue($handler->verifySecret('my-webhook-secret'));
    }

    public function testVerifySecretWithInvalidSecret(): void
    {
        $handler = new WebhookHandler('my-webhook-secret');

        $this->assertFalse($handler->verifySecret('wrong-secret'));
    }

    public function testVerifySecretThrowsWhenNotConfigured(): void
    {
        $handler = new WebhookHandler();

        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('No secret configured');

        $handler->verifySecret('any');
    }

    public function testIsValidationRequestForGet(): void
    {
        $handler = new WebhookHandler();

        $this->assertTrue($handler->isValidationRequest('GET'));
        $this->assertTrue($handler->isValidationRequest('get'));
    }

    public function testIsValidationRequestForPost(): void
    {
        $handler = new WebhookHandler();

        $this->assertFalse($handler->isValidationRequest('POST'));
    }

    public function testHandleReturnsPayload(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->handle($this->subscribePayload());

        $this->assertInstanceOf(WebhookPayload::class, $payload);
        $this->assertTrue($payload->isSubscribe());
    }

    public function testMergeFieldsSkipsEmptyValues(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse([
            'type' => 'subscribe',
            'fired_at' => '2026-03-16 21:00:00',
            'data' => [
                'email' => 'user@example.com',
                'list_id' => 'abc123',
                'merges' => [
                    'FNAME' => 'John',
                    'LNAME' => '',
                    'PHONE' => '',
                ],
            ],
        ]);

        $this->assertSame(['FNAME' => 'John'], $payload->mergeFields);
    }

    public function testProfileUpdateEvent(): void
    {
        $handler = new WebhookHandler();
        $payload = $handler->parse([
            'type' => 'profile',
            'fired_at' => '2026-03-16 21:00:00',
            'data' => [
                'email' => 'user@example.com',
                'list_id' => 'abc123',
                'merges' => ['FNAME' => 'Jane'],
            ],
        ]);

        $this->assertTrue($payload->isProfileUpdate());
        $this->assertSame('Jane', $payload->getMergeField('FNAME'));
    }
}
