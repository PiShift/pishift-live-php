<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * What was said to a voice agent (the agent.transcript webhook). PiShift Live
 * keeps no copy and sends it once: store it if you need it.
 */
final class AgentTranscript extends Data
{
    /**
     * @param  string|null  $summary  one or two sentences by the agent's model
     * @param  list<array{role: string, text: string, at: string, interrupted: bool}>  $messages  role is "person" or
     *                                                                                            "agent"; interrupted: the person spoke over it
     */
    public function __construct(
        public readonly ?string $summary,
        public readonly array $messages,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(self::nstr($a, 'summary'), self::list($a, 'messages', fn (array $m) => [
            'role' => self::str($m, 'role'),
            'text' => self::str($m, 'text'),
            'at' => self::str($m, 'at'),
            'interrupted' => self::bool($m, 'interrupted'),
        ]));
    }
}
