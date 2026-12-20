<?php

namespace Tests\Feature;

use App\Jobs\RunTraining;
use App\Models\User;
use App\Modules\AI\LocalModel;
use App\Modules\Training\ArticleSource;
use App\Modules\Training\TrainingRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/training';

    public function test_training_requires_owner_review_and_independent_splits(): void
    {
        Queue::fake();
        $this->getJson(self::API)->assertUnauthorized();
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $rows = [];
        foreach (['train', 'validation', 'test'] as $i => $name) {
            $rows[] = ['source' => "doc $i", 'original' => "AI draft $i", 'preferred' => "Human revision $i"];
        }
        $this->postJson(self::API.'/samples', compact('rows'))->assertInvalid('permission');
        $this->postJson(self::API.'/samples', ['rows' => $rows, 'permission' => true])->assertOk();
        $this->postJson(self::API.'/runs', ['action' => 'train'])->assertUnprocessable();
        $samples = $this->getJson(self::API)->json('samples');
        foreach ($samples as $i => $row) {
            $this->patchJson(self::API.'/samples/'.$row['id'], ['permission' => true, 'preferred' => $row['preferred'], 'split' => ['train', 'validation', 'test'][$i], 'status' => 'approved'])->assertOk();
        }
        $this->postJson(self::API.'/runs', ['action' => 'train'])->assertOk();
        $this->postJson(self::API.'/runs', ['action' => 'library'])->assertConflict();
        Queue::assertPushed(RunTraining::class, 1);
        $this->actingAs(User::factory()->create());
        $this->getJson(self::API)->assertJsonCount(0, 'samples')->assertJsonCount(0, 'runs');
        $this->patchJson(self::API.'/samples/'.$samples[0]['id'], ['status' => 'rejected'])->assertNotFound();
    }

    public function test_library_reads_only_versions_from_before_2019(): void
    {
        $text = trim(str_repeat('Tea spread along the trade routes. ', 30));
        Http::fake(function ($request) use ($text) {
            $q = $request->data();
            if (! str_contains($request->url(), 'en.wikipedia.org')) {
                return Http::response([]);
            }
            if (isset($q['list'])) {
                return Http::response(['query' => ['search' => [['title' => 'New page', 'pageid' => 1], ['title' => 'Used page', 'pageid' => 2], ['title' => 'Old page', 'pageid' => 3]]]]);
            }
            if ($q['action'] === 'query') {
                $this->assertSame('2018-12-31T23:59:59Z', $q['rvstart']);
                $this->assertNotEquals(2, $q['pageids']);

                return Http::response(['query' => ['pages' => [$q['pageids'] == 3 ? ['revisions' => [['revid' => 77]]] : []]]]);
            }
            $this->assertEquals(77, $q['oldid']);

            return Http::response(['parse' => ['text' => "<table><tr><td><p>Box. $text</p></td></tr></table><p>$text<sup>[1]</sup></p>"]]);
        });
        $used = ['https://en.wikipedia.org/w/index.php?title=Used_page&oldid=5'];
        $this->assertSame(['https://en.wikipedia.org/w/index.php?title=Old_page&oldid=77' => $text], iterator_to_array((new ArticleSource)->library('', $used)));
    }

    public function test_passages_drop_headings_fragments_and_notices(): void
    {
        $line = 'The river carried timber and grain to the towns along the coast';
        $body = "$line,\nand $line.";
        $text = "CHAPTER ONE\n$body\n\nand ended here. $body\n\nCopyright notice. $body";
        $this->assertSame(["$line, and $line."], (new ArticleSource)->passages($text));
    }

    public function test_uploaded_book_becomes_pending_pairs_and_skips_bad_drafts(): void
    {
        if (! LocalModel::installed()) {
            $this->markTestSkipped('Install local model to exercise local processing.');
        }
        Queue::fake();
        $this->actingAs($user = User::factory()->create());
        $passages = array_map(fn (int $n): string => "In chapter $n the harbour filled with boats. ".trim(str_repeat('The crews unloaded their cargo before dawn. ', 25)), range(1, 130));
        $file = UploadedFile::fake()->createWithContent('book.txt', implode("\n\n", $passages));
        $this->postJson(self::API.'/runs', ['action' => 'document', 'file' => $file])->assertInvalid('permission');
        $this->post(self::API.'/runs', ['action' => 'document', 'file' => $file, 'permission' => '1'], ['Accept' => 'application/json'])->assertOk();
        $job = Queue::pushed(RunTraining::class)->first();
        $this->assertCount(RunTraining::BATCH, $job->passages);
        $this->assertSame($passages[0], $job->passages[0]);
        $drafts = Process::sequence()->push(Process::result(exitCode: 1));
        foreach (array_slice($job->passages, 1) as $i => $passage) {
            $drafts->push(json_encode(['text' => $i ? "Draft: $passage" : 'Number lost.']));
        }
        Process::fake(['*refine.mjs*' => $drafts, '*dataset.py*' => Process::sequence()->push('[{"error":"Numbers differ"}]')->whenEmpty(Process::result('[{"original":"ok"}]'))]);
        $this->app->call([$job, 'handle']);
        $this->getJson(self::API)->assertJsonPath('runs.0.status', 'review')->assertJsonCount(RunTraining::BATCH - 2, 'samples')
            ->assertJsonPath('samples.0.status', 'pending')->assertJsonPath('samples.0.source', 'book.txt');
        $this->assertDatabaseHas('training_samples', ['user_id' => $user->id, 'preferred' => $job->passages[2], 'original' => 'Draft: '.$job->passages[2]]);
    }

    public function test_collection_waits_while_the_writer_is_busy(): void
    {
        if (! LocalModel::installed()) {
            $this->markTestSkipped('Install local model to exercise local processing.');
        }
        Queue::fake();
        $user = User::factory()->create();
        app(TrainingRepository::class)->queue($user->id, 'document', 'book.txt', ['The harbour filled with boats.']);
        Process::fake(['*refine.mjs*' => Process::result('{"text":"Boats filled the harbour."}'), '*dataset.py*' => Process::result('[{"original":"ok"}]')]);
        $writer = Cache::lock('writing-local-model', 135);
        $writer->get();
        Sleep::fake();
        Sleep::whenFakingSleep(fn () => $writer->release());
        $this->app->call([Queue::pushed(RunTraining::class)->first(), 'handle']);
        Sleep::assertSleptTimes(1);
        $this->assertDatabaseHas('training_samples', ['user_id' => $user->id, 'original' => 'Boats filled the harbour.']);
    }

    public function test_paragraphs_join_into_long_passages(): void
    {
        $paragraph = trim(str_repeat('The crews unloaded their cargo before dawn. ', 12));
        $text = implode("\n\n", array_map(fn (int $n): string => "Day $n was cold. $paragraph", range(1, 9)));
        $passages = (new ArticleSource)->passages($text);
        $this->assertCount(3, $passages);
        $this->assertSame(2, substr_count($passages[0], "\n\n"));
        $this->assertLessThanOrEqual(2000, max(array_map(mb_strlen(...), $passages)));
    }

    public function test_job_abandoned_by_a_stopped_worker_can_be_restarted(): void
    {
        Queue::fake();
        $this->actingAs($user = User::factory()->create());
        $repo = app(TrainingRepository::class);
        $id = $repo->queue($user->id, 'library');
        $repo->runs($user->id)->update(['status' => 'running']);
        $this->postJson(self::API.'/runs', ['action' => 'library'])->assertConflict();
        $repo->runs($user->id)->update(['updated_at' => now()->subMinutes(21)]);
        $this->postJson(self::API.'/runs', ['action' => 'library'])->assertOk();
        $this->assertDatabaseHas('training_runs', ['id' => $id, 'status' => 'failed']);
    }

    public function test_csv_import_cannot_approve_itself(): void
    {
        $this->actingAs(User::factory()->create());
        $file = UploadedFile::fake()->createWithContent('pairs.csv', "source,original,preferred,status\narticle,First,Second,approved");
        $this->postJson(self::API.'/samples', ['permission' => '1', 'file' => $file])->assertOk();
        $this->getJson(self::API)->assertJsonPath('samples.0.status', 'pending');
    }

    public function test_approval_checks_decimal_values_against_the_reference(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson(self::API.'/samples', ['rows' => [['original' => 'Water freezes at 28. 4 degrees.', 'preferred' => 'The temperature is 28.4 degrees.', 'source' => 'NOAA oceanfreeze']], 'permission' => true])->assertOk();
        $id = $this->getJson(self::API)->json('samples.0.id');
        $url = self::API.'/samples/'.$id;
        $data = ['permission' => true, 'split' => 'train', 'status' => 'approved'];
        $this->patchJson($url, $data + ['preferred' => 'The temperature is 29.4 degrees.'])->assertInvalid('preferred');
        $this->assertDatabaseHas('training_samples', ['id' => $id, 'status' => 'pending']);
        $this->patchJson($url, $data + ['preferred' => 'The temperature is 28.4 degrees.'])->assertOk();
    }
}
