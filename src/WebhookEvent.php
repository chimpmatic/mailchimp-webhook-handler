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

enum WebhookEvent: string
{
    case Subscribe = 'subscribe';
    case Unsubscribe = 'unsubscribe';
    case ProfileUpdate = 'profile';
    case EmailChanged = 'upemail';
    case Cleaned = 'cleaned';
    case Campaign = 'campaign';
}
