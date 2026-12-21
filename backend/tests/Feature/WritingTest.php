<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AI\LocalModel;
use App\Modules\Training\TrainingRepository;
use App\Modules\Writing\RevisionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WritingTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['text' => 'Sales rose 10% [1].', 'mode' => 'Natural', 'intensity' => 'Balanced'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['writing.provider' => 'openai', 'writing.key' => 'test']);
    }

    private function response(string $text): array
    {
        return ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => $text]]]];
    }

    public function test_session_and_draft_history(): void
    {
        $this->getJson('/api/v1/documents')->assertUnauthorized();
        $user = ['email' => 'writer@example.org', 'password' => 'long-password', 'name' => 'Author'];
        $this->postJson('/api/v1/auth/register', $user)->assertOk()->assertJsonPath('user.name', 'Author');
        $id = $this->postJson('/api/v1/documents', ['text' => 'First'])->assertOk()->json('data.document_id');
        $this->postJson('/api/v1/documents', ['text' => 'Second', 'document_id' => $id])->assertJsonPath('data.version', 2);
        $this->getJson("/api/v1/documents/$id/revisions")->assertJsonPath('data.0.original', 'Second')->assertJsonCount(2, 'data');
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', $user)->assertOk();
        $this->deleteJson("/api/v1/documents/$id")->assertNoContent();
        $this->assertDatabaseCount('document_revisions', 0);
    }

    public function test_refinement_feedback_and_owner_isolation(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['api.openai.com/*' => Http::response($this->response('Sales increased 10% [1].'))]);
        $row = $this->postJson('/api/v1/text/process', self::INPUT)->assertOk()->assertJsonPath('data.output', 'Sales increased 10% [1].')->json('data');
        $id = $row['document_id'];
        $rating = ['revision_id' => $row['id'], 'helpful' => true];
        $this->postJson('/api/v1/feedback', $rating)->assertNoContent();
        $this->assertDatabaseHas('ai_feedback', $rating);
        $this->actingAs(User::factory()->create());
        $this->getJson("/api/v1/documents/$id/revisions")->assertNotFound();
        $this->deleteJson("/api/v1/documents/$id")->assertNotFound();
        $this->postJson('/api/v1/text/process', self::INPUT + ['document_id' => $id])->assertNotFound();
        $this->postJson('/api/v1/feedback', $rating)->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_unsafe_results_are_reported_and_failed_ones_are_not_saved(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['api.openai.com/*' => Http::sequence()->push($this->response('Sales rose 20% [1].'))->pushStatus(500)]);
        $id = $this->assertKept(self::INPUT, 'Sales rose 20% [1].')['document_id'];
        $this->getJson("/api/v1/documents/$id/revisions")->assertJsonPath('data.0.report.0.suggestion', 'Sales rose 20% [1].');
        $this->postJson('/api/v1/text/process', self::INPUT)->assertStatus(502);
        config(['writing.key' => null]);
        $this->postJson('/api/v1/text/process', self::INPUT)->assertStatus(503);
        $this->postJson('/api/v1/text/process', ['text' => 'Test'])->assertInvalid(['mode', 'intensity']);
        $this->assertDatabaseCount('documents', 1);
    }

    public function test_normalization_preserves_indentation_and_drafts_preserve_original_spacing(): void
    {
        $this->actingAs(User::factory()->create());
        $text = "   Heading  \r\n\r\nText   ";
        $this->postJson('/api/v1/text/normalize', compact('text'))->assertOk()->assertJsonPath('text', "   Heading\n\nText");
        $this->postJson('/api/v1/documents', compact('text'))->assertOk()->assertJsonPath('data.original', $text);
        $this->postJson('/api/v1/documents', ['text' => '  '])->assertInvalid(['text']);
    }

    public function test_drafts_keep_edited_refined_text(): void
    {
        $this->actingAs(User::factory()->create());
        $id = $this->postJson('/api/v1/documents', ['text' => 'First', 'output' => " My edit \n"])->assertOk()->json('data.document_id');
        $this->getJson("/api/v1/documents/$id/revisions")->assertJsonPath('data.0.output', " My edit \n");
        $this->postJson('/api/v1/documents', ['text' => 'First', 'output' => ''])->assertOk()->assertJsonPath('data.output', null);
    }

    public function test_guard_rejects_changed_negation_and_certainty_but_allows_equivalents(): void
    {
        $guard = new RevisionGuard;
        $guard->checkOutput('It is not safe and may fail.', 'It isn’t safe and might fail.');
        $guard->checkOutput('Guests cannot enter.', "Guests can't come in.");
        foreach ([
            ['The drug is not safe.', 'The drug is safe.'],
            ["The drug isn't safe.", 'The drug is safe.'],
            ['The drug is safe.', 'The drug is not safe.'],
            ['Results may improve.', 'Results will improve.'],
            ['Staff must attend.', 'Staff should attend.'],
        ] as [$source, $text]) {
            try {
                $guard->checkOutput($source, $text);
            } catch (ValidationException) {
                continue;
            }
            $this->fail("Accepted: $source => $text");
        }
        $this->addToAssertionCount(1);
    }

    public function test_check_returns_corrections_without_saving(): void
    {
        $this->postJson('/api/v1/text/check', ['text' => 'She say hello.'])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        Http::fake(['api.openai.com/*' => Http::response($this->response('She says hello.'))]);
        $this->postJson('/api/v1/text/check', ['text' => 'She say hello.'])->assertOk()->assertExactJson(['text' => 'She says hello.', 'unchecked' => 0]);
        $this->postJson('/api/v1/text/check', ['text' => ''])->assertInvalid(['text']);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_custom_style_requires_instructions_and_protects_citations_and_links(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['text' => 'See [Smith] https://example.org', 'mode' => 'Custom', 'intensity' => 'Light'];
        $this->postJson('/api/v1/text/process', $data)->assertInvalid(['style']);
        Http::fake(['api.openai.com/*' => Http::response($this->response('See [Doe] https://example.net'))]);
        $this->assertKept($data + ['style' => 'Plain language'], 'See [Doe] https://example.net');
    }

    public function test_local_refinement_uses_no_key_and_never_falls_back_to_http(): void
    {
        if (! LocalModel::installed()) {
            $this->markTestSkipped('Install local model to exercise local processing.');
        }
        config(['writing.provider' => 'local', 'writing.key' => null]);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/auth/me')->assertJsonPath('local', true)->assertJsonPath('configured', true)->assertJsonPath('localModel', LocalModel::name());
        Process::fake(['*' => Process::sequence()->push($this->localAnswer(['text' => 'Sales increased 10% [1].']))->push(Process::result(exitCode: 2))->push(Process::result(exitCode: 1))]);
        $this->postJson('/api/v1/text/process', self::INPUT)->assertOk()->assertJsonPath('data.output', 'Sales increased 10% [1].')->assertJsonPath('data.model', LocalModel::name());
        Process::assertRan(fn ($process): bool => json_decode($process->input, true) === [
            'source' => self::INPUT['text'], 'style' => 'Natural', 'intensity' => 'Balanced', 'settings' => config('writing.inference'),
        ]);
        $this->postJson('/api/v1/text/process', self::INPUT)->assertUnprocessable();
        $this->postJson('/api/v1/text/process', self::INPUT)->assertStatus(503);
        $this->assertDatabaseCount('documents', 1);
        Http::assertNothingSent();
    }

    public function test_chosen_local_model_is_used_and_unavailable_ones_are_rejected(): void
    {
        if (array_diff(['3b', '0.5b'], LocalModel::available())) {
            $this->markTestSkipped('Install both local models to exercise the choice.');
        }
        config(['writing.provider' => 'local']);
        $this->actingAs($user = User::factory()->create());
        $personal = ['id' => 'personal', 'name' => 'Qwen 0.5B · personal LoRA'];
        $this->getJson('/api/v1/auth/me')->assertJsonPath('model', '3b')->assertJsonCount(2, 'models')->assertJsonMissing($personal);
        $this->postJson('/api/v1/text/process', self::INPUT + ['model' => 'missing'])->assertInvalid('model');
        $this->postJson('/api/v1/text/process', self::INPUT + ['model' => 'personal'])->assertConflict();

        $run = (string) Str::uuid();
        app(TrainingRepository::class)->runs($user->id)->insert(['id' => $run, 'user_id' => $user->id, 'action' => 'train', 'status' => 'ready', 'message' => '', 'active' => true]);
        $this->getJson('/api/v1/auth/me')->assertJsonPath('model', 'personal')->assertJsonFragment($personal);
        Process::fake(fn ($process) => Process::result(end($process->command) === '0.5b' ? $this->localAnswer(['text' => 'Sales increased 10% [1].']) : '{"text":"Sales increased 10% [1]."}'));
        $this->postJson('/api/v1/text/process', self::INPUT + ['model' => '0.5b'])->assertOk()->assertJsonPath('data.model', LocalModel::name('0.5b'));
        Process::assertRan(fn ($process): bool => end($process->command) === '0.5b');
        foreach ([['model' => 'personal'], []] as $choice) {
            $this->postJson('/api/v1/text/process', self::INPUT + $choice)->assertOk()->assertJsonPath('data.model', "Qwen-0.5B-LoRA/$run");
        }
        $this->postJson('/api/v1/text/check', ['text' => 'She say hello.', 'model' => '0.5b'])->assertOk();
        Process::assertRanTimes(fn ($process): bool => end($process->command) === '0.5b', 2);
    }

    public function test_unchanged_text_and_altered_citations_are_reported(): void
    {
        $this->actingAs(User::factory()->create());
        $input = ['text' => 'Revenue rose (Smith, 2026a).'] + self::INPUT;
        Http::fake(['api.openai.com/*' => Http::sequence()->push($this->response($input['text']))->push($this->response('Revenue increased (Smith, 2026b).'))]);
        $this->postJson('/api/v1/text/process', $input)->assertOk()->assertJsonPath('data.output', $input['text'])->assertJsonPath('data.report.0.status', 'unchanged');
        $this->assertKept($input, 'Revenue increased (Smith, 2026b).');
    }

    public function test_one_unsafe_paragraph_does_not_discard_the_others(): void
    {
        config(['writing.provider' => 'local']);
        if (! LocalModel::installed()) {
            $this->markTestSkipped('Install local model to exercise local processing.');
        }
        $this->actingAs(User::factory()->create());
        $source = "Title\n\nSales rose 10%.\n\nIt may rain.\n\nCosts fell.";
        // The second answer pretends that the Node checks missed a changed number.
        Process::fake(['*' => Process::result($this->localAnswer(
            ['source' => 'Title', 'text' => 'Title', 'separator' => "\n\n", 'status' => 'heading', 'attempts' => 0],
            ['source' => 'Sales rose 10%.', 'text' => 'Sales rose 20%.', 'separator' => "\n\n"],
            ['source' => 'It may rain.', 'text' => 'It may rain.', 'separator' => "\n\n", 'status' => 'kept', 'attempts' => 3, 'reasons' => ['Reason'], 'suggestion' => 'It will rain.'],
            ['source' => 'Costs fell.', 'text' => 'Costs went down.'],
        ))]);
        $data = $this->postJson('/api/v1/text/process', ['text' => $source] + self::INPUT)->assertOk()->json('data');
        $this->assertSame("Title\n\nSales rose 10%.\n\nIt may rain.\n\nCosts went down.", $data['output']);
        $this->assertSame(['heading', 'kept', 'kept', 'rewritten'], array_column($data['report'], 'status'));
        $this->assertSame([null, 'Sales rose 20%.', 'It will rain.', null], array_column($data['report'], 'suggestion'));
        $this->assertNotEmpty($data['report'][1]['reasons']);
        $this->getJson("/api/v1/documents/{$data['document_id']}/revisions")->assertJsonPath('data.0.report', $data['report']);
        // Check my writing shows every correction, because the author accepts each one.
        $this->postJson('/api/v1/text/check', ['text' => $source])->assertOk()->assertJsonPath('text', "Title\n\nSales rose 20%.\n\nIt will rain.\n\nCosts went down.")->assertJsonPath('unchecked', 0);
    }

    public function test_check_says_when_paragraphs_were_not_reached(): void
    {
        config(['writing.provider' => 'local']);
        if (! LocalModel::installed()) {
            $this->markTestSkipped('Install local model to exercise local processing.');
        }
        $this->actingAs(User::factory()->create());
        Process::fake(['*' => Process::result($this->localAnswer(['text' => self::INPUT['text'], 'status' => 'kept', 'attempts' => 0, 'reasons' => ['No time']]))]);
        $this->postJson('/api/v1/text/check', ['text' => self::INPUT['text']])->assertOk()->assertExactJson(['text' => self::INPUT['text'], 'unchecked' => 1]);
    }

    public function test_guard_applies_the_same_rules_as_the_local_pipeline(): void
    {
        $guard = new RevisionGuard;
        foreach (json_decode(file_get_contents(base_path('../ai-service/check-cases.json')), true, flags: JSON_THROW_ON_ERROR) as $case) {
            $this->assertSame($case['ok'], $guard->problems($case['source'], $case['text']) === [], $case['source'].' => '.$case['text']);
        }
    }

    public function test_local_model_selection_is_explicit_and_unknown_models_fail_closed(): void
    {
        config(['writing.provider' => 'local', 'writing.local_model' => '3b']);
        $this->assertSame('Qwen2.5-3B-Instruct-Q4_K_M', LocalModel::name());
        config(['writing.local_model' => '0.5b']);
        $this->assertSame('Qwen2.5-0.5B-Instruct-Q4_K_M', LocalModel::name());
        config(['writing.local_model' => 'missing']);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/auth/me')->assertJsonPath('configured', false);
        $this->postJson('/api/v1/text/process', self::INPUT)->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_rejects_spliced_input_before_generation(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/v1/text/process', ['text' => 'Services that alreaIntroduction  The hotel provides rooms.'] + self::INPUT)->assertInvalid(['text']);
        Http::assertNothingSent();
    }

    public function test_broken_revisions_never_become_the_output(): void
    {
        $this->actingAs(User::factory()->create());
        $input = ['text' => 'The brand is a midscale brand in Accor’s division. In the third quarter of 2026, the property offered rooms. The ownership arrangements remain unverified.'] + self::INPUT;
        $broken = [str_repeat('Another version. ', 6).$input['text']];
        foreach (['midscale' => '-range', 'Accor’s' => 'Accors', 'third quarter' => 'quarter', 'offered' => 'provided', 'unverified' => 'confirmed', 'The brand' => 'The alreaIntroduction The brand'] as $from => $to) {
            $broken[] = str_replace($from, $to, $input['text']);
        }
        $sequence = Http::sequence();
        array_map(fn (string $text) => $sequence->push($this->response($text)), $broken);
        Http::fake(['api.openai.com/*' => $sequence]);
        foreach ($broken as $text) {
            $this->assertKept($input, $text);
        }
    }

    /** The author's text stays and the rejected rewrite is returned with a reason. */
    private function assertKept(array $input, string $rejected): array
    {
        $data = $this->postJson('/api/v1/text/process', $input)->assertOk()->assertJsonPath('data.output', $input['text'])->json('data');
        $this->assertSame(['kept', $rejected], [$data['report'][0]['status'], $data['report'][0]['suggestion']]);
        $this->assertNotEmpty($data['report'][0]['reasons']);

        return $data;
    }

    private function localAnswer(array ...$paragraphs): string
    {
        return json_encode(['paragraphs' => array_map(fn (array $p): array => $p + [
            'source' => self::INPUT['text'], 'separator' => '', 'status' => 'rewritten', 'attempts' => 1, 'reasons' => [], 'warnings' => [], 'suggestion' => null,
        ], $paragraphs)]);
    }
}
