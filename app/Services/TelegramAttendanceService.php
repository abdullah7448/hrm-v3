<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramAttendanceService
{
    public const DEFAULT_INVITE_URL = 'https://t.me/+cUWlS0dmWRJlYjg9';

    public function getSettings(): array
    {
        $enabledRaw = SystemSetting::getValue('telegram_enabled');
        $botToken = SystemSetting::getValue('telegram_bot_token', (string) env('TELEGRAM_BOT_TOKEN', ''));
        $chatId = SystemSetting::getValue('telegram_chat_id', (string) env('TELEGRAM_CHAT_ID', ''));
        $inviteUrl = SystemSetting::getValue('telegram_group_invite_url', self::DEFAULT_INVITE_URL);

        return [
            'enabled' => $enabledRaw === null ? ($botToken !== '' && $chatId !== '') : ($enabledRaw === '1'),
            'bot_token' => (string) ($botToken ?? ''),
            'chat_id' => (string) ($chatId ?? ''),
            'group_invite_url' => (string) ($inviteUrl ?: self::DEFAULT_INVITE_URL),
        ];
    }

    public function saveSettings(array $data): void
    {
        SystemSetting::setValue('telegram_enabled', ! empty($data['enabled']) ? '1' : '0');
        SystemSetting::setValue('telegram_bot_token', trim((string) ($data['bot_token'] ?? '')));
        SystemSetting::setValue('telegram_chat_id', trim((string) ($data['chat_id'] ?? '')));
        SystemSetting::setValue(
            'telegram_group_invite_url',
            trim((string) ($data['group_invite_url'] ?? '')) ?: self::DEFAULT_INVITE_URL
        );
    }

    public function formatEmployeeMention(User $user): string
    {
        $safeName = $this->escapeHtml($user->name ?: 'Employee');
        $rawId = trim((string) ($user->telegram_id ?? ''));

        if ($rawId === '') {
            return "<b>{$safeName}</b>";
        }

        // Pure numeric Telegram User ID -> clickable Telegram mention
        if (ctype_digit($rawId)) {
            return "<a href=\"tg://user?id={$rawId}\">{$safeName}</a>";
        }

        // Telegram @username (supports "@username", "username", or "https://t.me/username")
        $username = preg_replace('#^https?://(t\.me|telegram\.me)/#i', '', $rawId);
        $username = ltrim(trim((string) $username), '@');
        $username = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $username);

        if ($username !== '') {
            return "<b>{$safeName}</b> (@{$username})";
        }

        return "<b>{$safeName}</b>";
    }

    public function buildPunchMessage(User $user, string $type, Carbon $punchTime, array $extra = []): string
    {
        $mention = $this->formatEmployeeMention($user);
        $time12h = $punchTime->format('h:i A');
        $dateLabel = $punchTime->format('d M Y');
        $companyName = $user->relationLoaded('company')
            ? $user->company?->name
            : $user->company()->value('name');

        $lines = [];

        if ($type === 'check_out') {
            $lines[] = '🔴 <b>Out Time</b>';
            $lines[] = "👤 {$mention}";
            if ($companyName) {
                $lines[] = '🏢 ' . $this->escapeHtml($companyName);
            }
            $lines[] = "⏰ <b>Out Time:</b> {$time12h}";
            if (! empty($extra['working_minutes'])) {
                $lines[] = '⏱ <b>Working:</b> ' . $this->formatDuration((int) $extra['working_minutes']);
            }
            $lines[] = "📅 <b>Date:</b> {$dateLabel}";
        } else {
            $status = ucfirst((string) ($extra['status'] ?? 'present'));
            $lines[] = '🟢 <b>In Time</b>';
            $lines[] = "👤 {$mention}";
            if ($companyName) {
                $lines[] = '🏢 ' . $this->escapeHtml($companyName);
            }
            $lines[] = "⏰ <b>In Time:</b> {$time12h}";
            $lines[] = "📌 <b>Status:</b> {$this->escapeHtml($status)}";
            $lines[] = "📅 <b>Date:</b> {$dateLabel}";
        }

        return implode("\n", $lines);
    }

    public function sendPunchNotification(User $user, string $type, Carbon $punchTime, array $extra = []): array
    {
        $settings = $this->getSettings();

        if (! $settings['enabled'] || $settings['bot_token'] === '' || $settings['chat_id'] === '') {
            return ['sent' => false, 'reason' => 'Telegram notifications disabled or not configured.'];
        }

        $message = $this->buildPunchMessage($user, $type, $punchTime, $extra);

        return $this->sendRawMessage($settings['bot_token'], $settings['chat_id'], $message);
    }

    public function sendTestMessage(?string $botToken = null, ?string $chatId = null): array
    {
        $settings = $this->getSettings();
        $token = trim((string) ($botToken ?? $settings['bot_token']));
        $targetChatId = trim((string) ($chatId ?? $settings['chat_id']));

        if ($token === '' || $targetChatId === '') {
            return [
                'sent' => false,
                'message' => 'Please enter both Bot Token and Group Chat ID first.',
            ];
        }

        $now = now();
        $text = implode("\n", [
            '✅ <b>BluHRM Telegram Attendance Connected!</b>',
            '🟢 <b>Sample In Time:</b> ' . $now->format('h:i A'),
            '📅 <b>Date:</b> ' . $now->format('d M Y'),
            'Every employee punch will now auto-post here.',
        ]);

        return $this->sendRawMessage($token, $targetChatId, $text);
    }

    public function detectGroupChats(?string $botToken = null): array
    {
        $settings = $this->getSettings();
        $token = trim((string) ($botToken ?? $settings['bot_token']));

        if ($token === '') {
            return [
                'ok' => false,
                'message' => 'Please enter your Telegram Bot Token first.',
                'chats' => [],
            ];
        }

        try {
            $response = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getUpdates", [
                'limit' => 50,
                'allowed_updates' => json_encode(['message', 'edited_message', 'channel_post', 'my_chat_member', 'chat_member']),
            ]);

            $json = $response->json();
            if (! $response->successful() || empty($json['ok'])) {
                return [
                    'ok' => false,
                    'message' => $json['description'] ?? 'Failed to fetch Telegram updates. Check your Bot Token.',
                    'chats' => [],
                ];
            }

            $chatsById = [];
            foreach ($json['result'] ?? [] as $update) {
                $candidates = [
                    $update['message']['chat'] ?? null,
                    $update['edited_message']['chat'] ?? null,
                    $update['channel_post']['chat'] ?? null,
                    $update['my_chat_member']['chat'] ?? null,
                ];

                foreach ($candidates as $chat) {
                    if (! is_array($chat) || ! isset($chat['id'])) {
                        continue;
                    }
                    $id = (string) $chat['id'];
                    $type = (string) ($chat['type'] ?? 'unknown');
                    $title = $chat['title']
                        ?? trim(($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? ''))
                        ?: ($chat['username'] ?? $id);

                    $chatsById[$id] = [
                        'id' => $id,
                        'title' => $title,
                        'type' => $type,
                    ];
                }
            }

            $chats = array_values($chatsById);

            if (empty($chats)) {
                return [
                    'ok' => true,
                    'message' => 'No group chats detected yet. In your Telegram group, send a slash command like /start or /ping (or make the bot an Admin), then click Detect again.',
                    'chats' => [],
                ];
            }

            return [
                'ok' => true,
                'message' => 'Detected ' . count($chats) . ' chat(s). Click one to select its Chat ID.',
                'chats' => $chats,
            ];
        } catch (\Throwable $e) {
            Log::warning('Telegram detectGroupChats failed: ' . $e->getMessage());

            return [
                'ok' => false,
                'message' => 'Could not reach Telegram API: ' . $e->getMessage(),
                'chats' => [],
            ];
        }
    }

    protected function sendRawMessage(string $botToken, string $chatId, string $htmlText): array
    {
        try {
            $response = Http::timeout(8)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $htmlText,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

            $json = $response->json();

            if ($response->successful() && ! empty($json['ok'])) {
                return [
                    'sent' => true,
                    'message' => 'Posted to Telegram group successfully!',
                    'telegram_message_id' => $json['result']['message_id'] ?? null,
                ];
            }

            $errorDesc = $json['description'] ?? ('HTTP ' . $response->status());
            Log::warning("Telegram sendMessage failed: {$errorDesc}");

            return [
                'sent' => false,
                'message' => "Telegram API error: {$errorDesc}",
            ];
        } catch (\Throwable $e) {
            Log::warning('Telegram sendMessage exception: ' . $e->getMessage());

            return [
                'sent' => false,
                'message' => 'Could not send Telegram message: ' . $e->getMessage(),
            ];
        }
    }

    protected function formatDuration(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0m';
        }
        $hrs = intdiv($minutes, 60);
        $rem = $minutes % 60;
        if ($hrs > 0 && $rem > 0) {
            return "{$hrs}h {$rem}m";
        }
        if ($hrs > 0) {
            return "{$hrs}h";
        }

        return "{$rem}m";
    }

    protected function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
