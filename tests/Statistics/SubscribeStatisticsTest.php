<?php

namespace DreamFactory\Core\MQTT\Tests\Statistics;

use DreamFactory\Core\MQTT\Jobs\Subscribe;
use DreamFactory\Core\PubSub\Contracts\MessageQueueInterface;
use DreamFactory\Core\Statistics\StatContext;
use DreamFactory\Core\Testing\TestCase;

/**
 * Subscription jobs mark the service calls they make as started by a subscription.
 */
class SubscribeStatisticsTest extends TestCase
{
    public function stage()
    {
        // no database needed
    }

    public function setUp(): void
    {
        if (!class_exists(StatContext::class)) {
            $this->markTestSkipped('The installed df-core has no request statistics.');
        }
        parent::setUp();
        StatContext::reset();
        StatContext::setMode(StatContext::MODE_CONSOLE);
    }

    public function tearDown(): void
    {
        if (class_exists(StatContext::class)) {
            StatContext::reset();
        }
        parent::tearDown();
    }

    public function testSubscriptionMarksTheSubscriptionOrigin()
    {
        $seen = null;
        $client = $this->createMock(MessageQueueInterface::class);
        $client->expects($this->once())->method('subscribe')->willReturnCallback(function () use (&$seen) {
            // the origin is set before messages are received
            $seen = StatContext::snapshot()['console_origin'];
        });

        (new Subscribe($client, [['topic' => 'orders', 'service' => 'db/_table/orders']]))->handle();

        $this->assertSame('subscription', $seen);
    }
}
