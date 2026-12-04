<?php

namespace Tests\Unit\Services\AI;

use App\Services\AI\ReplyGuard;
use App\Services\AI\ReplyStream;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReplyStreamTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function replies(): array
    {
        return [
            'two sentences' => ['Test for malaria. Is she drinking?', ['Test for malaria.', ' Is she drinking?']],
            'a decimal is not a sentence end' => ['Her temperature is 38.9 today.', ['Her temperature is 38.9 today.']],
            'quotes, line breaks and slashes' => ["Ask \"since when?\" first.\nThen check BP 90/60.", ['Ask "since when?"', ' first.', "\nThen check BP 90/60."]],
            'a list' => ["Check:\n- **Pulse**\n- artemether 80 mg\n- **Hydration**", ['Check:', "\n- **Pulse**", "\n- **Hydration**"]],
            'text outside ASCII' => ['Temperature ≥ 38 °C. Sannu 😀, let’s check.', ['Temperature ≥ 38 °C.', ' Sannu 😀, let’s check.']],
            'a dose is withheld' => ['Test first. Give artemether 80 mg now. Then review.', ['Test first.', ' Then review.']],
            'a provider name is withheld' => ['I run on GPT-9. I can help with this patient.', ['I can help with this patient.']],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('replies')]
    public function test_releases_checked_sentences_however_the_answer_is_split(string $reply, array $expected): void
    {
        foreach ([JSON_UNESCAPED_UNICODE, 0] as $flags) {
            foreach ([1, 2, 5, 1000] as $size) {
                $this->assertSame($expected, $this->released((string) json_encode(['scope' => 'clinical', 'reply' => $reply, 'summary' => 'Not for the chat. At all.'], $flags), $size));
            }
        }
    }

    public function test_holds_back_a_sentence_until_it_is_complete(): void
    {
        $this->assertSame(['Test first.'], $this->released('{"scope":"clinical","reply":"Test first. Give artemether 80', 4));
        $this->assertSame([], $this->released('{"scope":"clinical","reply":"Test first', 4));
    }

    public function test_keeps_an_out_of_scope_reply_short(): void
    {
        $json = (string) json_encode(['scope' => 'out_of_scope', 'reply' => 'I can’t help with that. Back to the patient? One goal. Two goals.']);

        $this->assertSame(['I can’t help with that.', ' Back to the patient?'], $this->released($json, 3));
    }

    /**
     * @return list<string>
     */
    private function released(string $json, int $size): array
    {
        $released = [];
        $stream = new ReplyStream(new ReplyGuard, function (string $sentence) use (&$released): void {
            $released[] = $sentence;
        });

        foreach (mb_str_split($json, $size) as $delta) {
            $stream->push($delta);
        }

        return $released;
    }
}
