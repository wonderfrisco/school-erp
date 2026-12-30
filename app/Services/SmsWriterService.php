<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;

/**
 * AI writing help for bulk SMS: shorten to one SMS, change the tone, fix the
 * grammar, or translate into a Ghanaian language. Uses Claude through the
 * official Anthropic SDK; hidden when no API key is configured.
 */
class SmsWriterService
{
    public const ACTIONS = [
        'shorten'   => 'Shorten to one SMS',
        'friendly'  => 'Make it warmer',
        'formal'    => 'Make it more formal',
        'grammar'   => 'Fix spelling & grammar',
        'translate' => 'Translate',
    ];

    public const LANGUAGES = [
        'twi'     => 'Twi (Asante)',
        'fante'   => 'Fante',
        'ewe'     => 'Ewe',
        'ga'      => 'Ga',
        'dagbani' => 'Dagbani',
    ];

    private const SYSTEM = <<<'PROMPT'
You edit SMS messages that a Ghanaian secondary school sends to parents, students and staff. You get the school's draft and one instruction, and you return the edited message.

The draft may contain placeholders in curly braces, such as {student_name}, {parent_name}, {balance} or {date}. The system replaces each one with real details for every recipient, so copy every placeholder into your message exactly as written, spelled the same and in braces, and never add a new one or fill one in yourself. A placeholder can move within the sentence if the grammar needs it.

Keep the facts the same: names, amounts, dates, times, places, phone numbers and what the reader is asked to do. Don't invent details the draft doesn't give. Write plain text only: no markdown, no emoji, no hashtags, no greeting or sign-off the draft didn't have, except where the instruction asks for a change of tone.

When the message is in English, use only plain keyboard characters: straight quotes, a hyphen instead of long dashes, three dots instead of an ellipsis character. Characters outside the basic SMS alphabet make each SMS hold 70 characters instead of 160, so every recipient costs more.

In "note", tell the sender in one short sentence anything they should check before sending, for example a detail you had to drop to fit the length, or that a translation should be read by a fluent speaker. Leave it empty when there is nothing to say.
PROMPT;

    public static function enabled(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * @return array{text: string, note: string}
     *
     * @throws \RuntimeException with a message fit to show the sender
     */
    public function rewrite(string $draft, string $action, ?string $language = null): array
    {
        if (! self::enabled()) {
            throw new \RuntimeException('AI writing help is not set up for this school.');
        }

        $instruction = $this->instruction($action, $language);
        $expected = $this->placeholders($draft);

        // One retry if the model drops or changes a placeholder.
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $result = $this->callModel(self::SYSTEM, "Instruction: {$instruction}\n\n<draft>\n{$draft}\n</draft>");
            $text = trim((string) ($result['text'] ?? ''));
            if ($text !== '' && $this->placeholders($text) === $expected) {
                return ['text' => $text, 'note' => trim((string) ($result['note'] ?? ''))];
            }
        }

        throw new \RuntimeException('The AI suggestion changed the {placeholders}, so it was not used. Try again, or edit by hand.');
    }

    private function instruction(string $action, ?string $language): string
    {
        return match ($action) {
            'shorten'   => 'Shorten this so it fits in one SMS: at most 160 characters, counting each placeholder as about 12 characters. Keep what the reader must know or do; drop pleasantries and repetition first.',
            'friendly'  => 'Make this warmer and friendlier, as a caring school would write to families, without making it longer than it needs to be.',
            'formal'    => 'Make this more formal and professional, as an official school notice, without making it much longer.',
            'grammar'   => 'Fix spelling, grammar and punctuation only. Keep the wording and tone otherwise unchanged.',
            'translate' => 'Translate this into '.(self::LANGUAGES[$language] ?? 'Twi (Asante)').' as people in Ghana write it in text messages, using that language\'s own letters (such as ɛ and ɔ) where they belong. Keep it as short as a natural translation allows.',
            default     => throw new \RuntimeException('Unknown writing action.'),
        };
    }

    /** @return list<string> sorted unique placeholders, e.g. ["{class}", "{student_name}"] */
    private function placeholders(string $text): array
    {
        preg_match_all('/\{\w+\}/', $text, $m);
        $found = array_values(array_unique($m[0]));
        sort($found);

        return $found;
    }

    /**
     * One request to Claude, asking for JSON {text, note}.
     *
     * @return array{text?: string, note?: string}
     */
    protected function callModel(string $system, string $prompt): array
    {
        $client = new Client(
            apiKey: (string) config('services.anthropic.key'),
            requestOptions: ['transporter' => new GuzzleClient(['timeout' => 40.0]), 'maxRetries' => 1],
        );

        try {
            $message = $client->beta->messages->create(
                model: (string) config('services.anthropic.model', 'claude-opus-5-6'),
                maxTokens: 16000,
                system: $system,
                messages: [['role' => 'user', 'content' => $prompt]],
                outputConfig: [
                    'effort' => 'low',
                    'format' => [
                        'type' => 'json_schema',
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'text' => ['type' => 'string', 'description' => 'The edited SMS message'],
                                'note' => ['type' => 'string', 'description' => 'One short sentence for the sender, or empty'],
                            ],
                            'required' => ['text', 'note'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                // If the main model declines, the API retries on a suitable fallback model.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException $e) {
            Log::warning('SMS writer: Anthropic key rejected');
            throw new \RuntimeException('AI writing help is not available: the API key was rejected.');
        } catch (RateLimitException $e) {
            throw new \RuntimeException('AI writing help is busy. Try again in a minute.');
        } catch (APIStatusException $e) {
            Log::warning('SMS writer API error: '.$e->getMessage());
            throw new \RuntimeException('AI writing help is not available right now. Try again shortly.');
        } catch (APIConnectionException $e) {
            Log::warning('SMS writer connection error: '.$e->getMessage());
            throw new \RuntimeException('Could not reach the AI service. Try again shortly.');
        }

        if ($message->stopReason !== 'end_turn') {
            throw new \RuntimeException($message->stopReason === 'refusal'
                ? 'The AI declined to rewrite this message.'
                : 'The AI could not finish a suggestion. Try again.');
        }

        foreach (array_reverse($message->content) as $block) {
            if ($block->type === 'text') {
                return (array) json_decode($block->text, true);
            }
        }

        return [];
    }
}
