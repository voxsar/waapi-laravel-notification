<?php

namespace Voxsar\WhatsAppNotification\Channels;

use Exception;
use  Voxsar\WhatsAppNotification\Jobs\SendWaapiHttpRequest;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class WaapiChannel
{
    public function __construct(private ?string $baseUrl = null)
    {
        $this->baseUrl = $baseUrl ?? config('whatsapp-notification.base_url', 'https://waapi.app/api/v1/instances/');
    }

    /**
     * Send the given notification.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! config('whatsapp-notification.enabled', true)) {
            Log::info('WAAPI channel is disabled');

            return;
        }

        $message = $notification->toWaapi($notifiable);

        if (! $message) {
            return;
        }

    $this->sendMessage($message);
    }

    /**
     * Send WhatsApp message via WAAPI
     */
    protected function sendMessage(array $message): void
    {
        $base = rtrim($this->baseUrl, '/').'/'.trim((string) config('whatsapp-notification.instance_id'));
        $url = rtrim($base, '/').'/client/action/send-message';
        $headers = [
            'Authorization' => 'Bearer '.config('whatsapp-notification.token'),
            'Content-Type' => 'application/json',
        ];
        $payload = $message;

        Log::info('Queueing WAAPI message', $message);
        // Dispatch the job to queue
        SendWaapiHttpRequest::dispatch($url, $payload, $headers);
    }
}