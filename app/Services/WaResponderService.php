<?php

namespace App\Services;

use App\Models\Donor;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class WaResponderService
{
    protected function safeSetting(string $key): ?string
    {
        try {
            return Setting::getValue($key);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function client(): PendingRequest
    {
        $baseUrl = rtrim((string) ($this->safeSetting('waresponder_base_url') ?? config('services.waresponder.base_url')), '/');
        $apiKey = (string) ($this->safeSetting('waresponder_api_key') ?? config('services.waresponder.api_key'));

        return Http::baseUrl($baseUrl)
            ->withHeaders([
                'X-API-Key' => $apiKey,
                'Authorization' => 'Bearer ' . $apiKey,
            ])
            ->acceptJson()
            ->asJson()
            ->timeout(35);
    }

    /**
     * Normalize Indonesian WhatsApp phone number to 628xxx while preserving @g.us group JIDs.
     */
    public function normalizePhone(string $phone): string
    {
        $trimmed = trim($phone);

        if (str_ends_with($trimmed, '@g.us')) {
            return $trimmed;
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public function sendText(string $phoneOrGroupJid, string $text): array
    {
        $response = $this->client()->post('/messages/send', [
            'phone' => $this->normalizePhone($phoneOrGroupJid),
            'type' => 'text',
            'message' => $text,
            'text' => $text,
        ]);

        $response->throw();

        return $response->json() ?? [];
    }

    public function sendImage(string $phone, string $imageUrl, string $caption = ''): array
    {
        $response = $this->client()->post('/messages/send', [
            'phone' => $this->normalizePhone($phone),
            'type' => 'image',
            'url' => $imageUrl,
            'caption' => $caption,
        ]);

        $response->throw();

        return $response->json() ?? [];
    }

    public function sendDocument(
        string $phone,
        string $documentUrl,
        string $filename,
        string $caption = '',
        string $mimetype = 'application/pdf'
    ): array {
        $response = $this->client()->post('/messages/send', [
            'phone' => $this->normalizePhone($phone),
            'type' => 'document',
            'url' => $documentUrl,
            'filename' => $filename,
            'mimetype' => $mimetype,
            'caption' => $caption,
        ]);

        $response->throw();

        return $response->json() ?? [];
    }

    public function sendAudio(
        string $phone,
        string $audioUrl,
        string $filename = 'Doa-LAZ-Al-Azhar.mp3',
        string $mimetype = 'audio/mpeg'
    ): array {
        $normalized = $this->normalizePhone($phone);

        $response = $this->client()->post('/messages/send', [
            'phone' => $normalized,
            'type' => 'audio',
            'url' => $audioUrl,
            'mimetype' => $mimetype,
        ]);

        if (in_array($response->status(), [400, 422], true)) {
            return $this->sendDocument(
                $normalized,
                $audioUrl,
                $filename,
                'Rekaman Doa Khusus dari LAZ Al Azhar Cilacap',
                $mimetype
            );
        }

        $response->throw();

        return $response->json() ?? [];
    }

    public function getGroups(): array
    {
        $response = $this->client()->get('/groups');
        $response->throw();

        $json = $response->json() ?? [];

        return $json['data'] ?? $json['groups'] ?? $json;
    }

    public function syncContact(Donor $donor): ?string
    {
        $phone = $this->normalizePhone($donor->phone_whatsapp);

        $search = $this->client()->get('/contacts', ['phone' => $phone]);
        $search->throw();

        $searchData = $search->json() ?? [];
        $total = (int) ($searchData['total'] ?? count($searchData['data'] ?? []));

        if ($total > 0) {
            $existingId = $searchData['data'][0]['id'] ?? $donor->wa_crm_contact_id;
            if ($existingId && $donor->wa_crm_contact_id !== (string) $existingId) {
                $donor->update(['wa_crm_contact_id' => (string) $existingId]);
            }

            return $existingId ? (string) $existingId : null;
        }

        $payload = [
            'name' => $donor->name,
            'phone' => $phone,
            'stage' => 'donatur',
            'source' => 'web_laz_cilacap',
        ];

        if (! empty($donor->email)) {
            $payload['email'] = $donor->email;
        }

        $create = $this->client()->post('/contacts', $payload);
        $create->throw();

        $createdData = $create->json() ?? [];
        $contactId = $createdData['data']['id'] ?? $createdData['id'] ?? null;

        if ($contactId) {
            $donor->update(['wa_crm_contact_id' => (string) $contactId]);
        }

        return $contactId ? (string) $contactId : null;
    }
}
