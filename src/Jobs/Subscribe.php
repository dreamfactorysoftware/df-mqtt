<?php

namespace DreamFactory\Core\MQTT\Jobs;

use DreamFactory\Core\PubSub\Jobs\BaseSubscriber;
use DreamFactory\Core\Statistics\StatContext;

class Subscribe extends BaseSubscriber
{
    /** {@inheritdoc} */
    public static function validatePayload(array $payload)
    {
        foreach ($payload as $i => $pd) {
            if (!isset($pd['topic']) || !isset($pd['service'])) {
                return false;
            }
            if (is_array($pd['service'])) {
                if (!isset($pd['service']['endpoint'])) {
                    return false;
                }
            } else {
                $payload[$i]['service'] = ['endpoint' => $pd['service']];
            }
        }

        return true;
    }

    /** {@inheritdoc} */
    public function handle()
    {
        static::markOrigin();
        $this->client->subscribe($this->payload);
    }

    /**
     * Request statistics (request statistics for administrators and licence reports): service calls made for
     * received messages are recorded as started by a subscription. No-op when the installed df-core has no request
     * statistics.
     */
    protected static function markOrigin()
    {
        if (!class_exists(StatContext::class)) {
            return;
        }
        try {
            StatContext::consoleOrigin('subscription');
        } catch (\Throwable $e) {
        }
    }
}
