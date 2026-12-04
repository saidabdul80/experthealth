<?php

namespace App\Services\AI;

use App\Enums\ReplyScope;
use Closure;

/**
 * Reads the reply out of a JSON answer while it is still being written, and
 * releases each sentence once it is complete and has passed the guard.
 */
class ReplyStream
{
    private string $json = '';

    private int $released = 0;

    private int $sent = 0;

    /**
     * @param  Closure(string): void  $release
     */
    public function __construct(private readonly ReplyGuard $guard, private readonly Closure $release) {}

    public function push(string $delta): void
    {
        $this->json .= $delta;

        [$reply, $isComplete] = $this->reply();
        $sentences = $this->guard->sentences(ltrim($reply));

        // The last sentence may still be growing until the closing quote arrives.
        $ready = $isComplete ? count($sentences) : count($sentences) - 1;
        $max = $this->guard->maxSentences($this->scope());

        for (; $this->released < $ready; $this->released++) {
            $sentence = $sentences[$this->released];

            if (($max !== null && $this->sent >= $max) || ! $this->guard->allows($sentence)) {
                continue;
            }

            ($this->release)($this->sent === 0 ? ltrim($sentence) : $sentence);
            $this->sent++;
        }
    }

    private function scope(): ?ReplyScope
    {
        return preg_match('/"scope"\s*:\s*"(\w+)"/', $this->json, $match) === 1 ? ReplyScope::tryFrom($match[1]) : null;
    }

    /**
     * @return array{string, bool}
     */
    private function reply(): array
    {
        if (preg_match('/"reply"\s*:\s*"([^"\\\\]*+(?:\\\\.[^"\\\\]*+)*+)("?)/s', $this->json, $match) !== 1) {
            return ['', false];
        }

        // A multi-part escape that has not fully arrived yet is left for later.
        $encoded = preg_replace('/(?:\\\\u[0-9a-fA-F]{0,3}|\\\\u[dD][89abAB][0-9a-fA-F]{2}(?:\\\\(?:u[0-9a-fA-F]{0,3})?)?)$/', '', $match[1]);
        $decoded = json_decode('"'.$encoded.'"');

        return [is_string($decoded) ? $decoded : '', $match[2] === '"'];
    }
}
