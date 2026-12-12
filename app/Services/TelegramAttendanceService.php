<?php

namespace App\Services;

use App\Models\Company;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramAttendanceService
{
    /**
     * One shared bot (global) posts into many groups; each company owns exactly
     * one group, stored on the companies table. A punch is only ever posted to
     * the punching employee's own company group — there is no global fallback.
     */
    public function getBotToken(): string
    {
        return trim((string) SystemSetting::getValue('telegram_bot_token', (string) env('TELEGRAM_BOT_TOKEN', '')));
    }

    public function saveBotToken(string $token): void
    {
        SystemSetting::setValue('telegram_bot_token', trim($token));
    }

    public function getCompanySettings(Company $company): array
    {
        return [
            'company_id' => $company->id,
            'company_name' => $company->name,
            'enabled' => (bool) $company->telegram_enabled,
            'chat_id' => (string) ($company->telegram_chat_id ?? ''),
            'group_invite_url' => (string) ($company->telegram_group_invite_url ?? ''),
        ];
    }

    public function saveCompanySettings(Company $company, array $data): void
    {
        $chatId = trim((string) ($data['chat_id'] ?? ''));
        $inviteUrl = trim((string) ($data['group_invite_url'] ?? ''));

        $company->forceFill([
            'telegram_enabled' => ! empty($data['enabled']),
            'telegram_chat_id' => $chatId !== '' ? $chatId : null,
            'telegram_group_invite_url' => $inviteUrl !== '' ? $inviteUrl : null,
        ])->save();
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
        $company = $user->company_id ? Company::find($user->company_id) : null;
        $token = $this->getBotToken();

        if (! $company || ! $company->telegram_enabled || trim((string) $company->telegram_chat_id) === '' || $token === '') {
            return ['sent' => false, 'reason' => "Telegram group not configured for this employee's company."];
        }

        $message = $this->buildPunchMessage($user, $type, $punchTime, $extra);

        return $this->sendRawMessage($token, trim((string) $company->telegram_chat_id), $message);
    }

    public function sendTestMessage(Company $company, ?string $chatId = null, ?string $botToken = null): array
    {
        $token = trim((string) ($botToken ?: $this->getBotToken()));
        $targetChatId = trim((string) ($chatId ?: $company->telegram_chat_id));

        if ($token === '' || $targetChatId === '') {
            return [
                'sent' => false,
                'message' => 'Bot Token and Group Chat ID are both required.',
            ];
        }

        $now = now();
        $text = implode("\n", [
            '✅ <b>BluHRM Telegram Attendance Connected!</b>',
            '🏢 ' . $this->escapeHtml((string) $company->name),
            '🟢 <b>Sample In Time:</b> ' . $now->format('h:i A'),
            '📅 <b>Date:</b> ' . $now->format('d M Y'),
            'Punches of this company only will auto-post here.',
        ]);

        return $this->sendRawMessage($token, $targetChatId, $text);
    }

    /**
     * @param  int|null  $forCompanyId  hide groups already assigned to other companies
     */
    public function detectGroupChats(?string $botToken = null, ?int $forCompanyId = null): array
    {
        $token = trim((string) ($botToken ?: $this->getBotToken()));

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
                    $type = (string) ($chat['type'] ?? 'unknown');
                    // Only detect actual groups / supergroups / channels — never personal DMs
                    if (! in_array($type, ['group', 'supergroup', 'channel'], true)) {
                        continue;
                    }
                    $id = (string) $chat['id'];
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

            // A group that already belongs to another company must never be offered here.
            $takenChatIds = Company::whereNotNull('telegram_chat_id')
                ->when($forCompanyId, fn ($q) => $q->where('id', '!=', $forCompanyId))
                ->pluck('telegram_chat_id')
                ->map(fn ($id) => (string) $id)
                ->all();
            $chatsById = array_diff_key($chatsById, array_flip($takenChatIds));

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
