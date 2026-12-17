<?php

namespace Tests\Feature;

use App\Jobs\RunTraining;
use App\Models\User;
use App\Modules\Training\ArticleSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/training';

    public function test_source_ignores_captions_and_blocks_external_sources(): void
    {
        $text = str_repeat('Water flows away from the coast. ', 5);
        Http::fake(['oceanservice.noaa.gov/*' => Http::response('<h1>Water</h1><figure><p>'.str_repeat('Caption ', 25).'</p></figure><p>'.$text.'</p>')]);
        $source = new ArticleSource;
        $this->assertSame(trim($text), $source->read('oceanblue'));
        $this->expectException(\InvalidArgumentException::class);
        $source->read('https://example.org');
    }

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
        $this->postJson(self::API.'/runs', ['action' => 'collect'])->assertConflict();
        Queue::assertPushed(RunTraining::class, 1);
        $this->actingAs(User::factory()->create());
        $this->getJson(self::API)->assertJsonCount(0, 'samples')->assertJsonCount(0, 'runs');
        $this->patchJson(self::API.'/samples/'.$samples[0]['id'], ['status' => 'rejected'])->assertNotFound();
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
