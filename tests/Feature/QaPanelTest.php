<?php

namespace Tests\Feature;

use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestRun;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class QaPanelTest extends ContentQaPanelTestCase
{
    public function test_index_create_logs_and_arabic_render(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->get('/admin/qa')
            ->assertOk()
            ->assertSee('Test cases')
            ->assertSee('New case');

        $this->actingAs($user)->get('/admin/qa/create')
            ->assertOk()
            ->assertSee('Create case');

        $this->actingAs($user)->get('/admin/qa/logs')
            ->assertOk()
            ->assertSee('QA logs');

        $this->actingAs($user)->get('/admin/qa?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('الجودة');
    }

    public function test_case_crud_runs_tickets_and_case_number_resolution(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->from('/admin/qa/create')->post('/admin/qa', [
            'product' => 'Parts',
            'view' => 'Catalog - List',
            'test' => 'Filter by make',
            'case_no' => 'FORGED',
        ])->assertSessionHasErrors('case_no');

        $this->actingAs($user)->post('/admin/qa', [
            'product' => 'Parts',
            'view' => 'Catalog - List',
            'test' => 'Filter by make',
            'priority' => 'H',
        ])->assertRedirect();

        $case = QaTestCase::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^CASE-\d{8}-PAR-001$/', (string) $case->case_no);
        $this->assertSame($user->email, $case->created_by);
        $this->assertSame(['Catalog', 'List'], $case->view_path);

        $this->actingAs($user)->get('/admin/qa/'.$case->test_id.'/edit')
            ->assertOk()
            ->assertSee('Filter by make');

        $this->actingAs($user)->patch('/admin/qa/'.$case->test_id, [
            'test' => 'Filter by model',
        ])->assertRedirect();
        $this->assertSame('Filter by model', $case->fresh()->test);

        $this->actingAs($user)->post('/admin/qa/'.$case->test_id.'/runs', [
            'is_passed' => true,
            'remark' => 'Verified',
        ])->assertRedirect();

        $this->actingAs($user)->post('/admin/qa/'.$case->test_id.'/tickets', [
            'url' => 'https://tickets.example.com/1',
        ])->assertRedirect();

        $this->assertDatabaseHas('qa_test_runs', ['test_id' => $case->test_id, 'is_passed' => true, 'tester' => $user->email]);
        $this->assertDatabaseHas('qa_tickets', ['test_id' => $case->test_id, 'provider' => 'local']);

        $this->actingAs($user)->get('/admin/qa')->assertOk()->assertSee($case->case_no);

        $this->actingAs($user)->delete('/admin/qa/'.$case->test_id)
            ->assertRedirect(route('panel.qa.index'));
        $this->assertDatabaseMissing('qa_test_cases', ['test_id' => $case->test_id]);
        $this->assertDatabaseMissing('qa_test_runs', ['test_id' => $case->test_id]);
        $this->assertDatabaseMissing('qa_tickets', ['test_id' => $case->test_id]);
    }

    public function test_dashboard_summary_filters_and_case_list_columns(): void
    {
        $user = $this->adminUser();

        $first = QaTestCase::query()->create([
            'product' => 'wDirect',
            'view' => 'Parts - List - Filters',
            'test' => 'Filter catalog',
            'release_version' => '20.0',
            'priority' => 'H',
            'created_by' => $user->email,
        ]);
        $second = QaTestCase::query()->create([
            'product' => 'wDirect',
            'view' => 'Parts - Details',
            'test' => 'Open part card',
            'release_version' => '15.0',
            'priority' => 'M',
            'created_by' => $user->email,
        ]);
        $other = QaTestCase::query()->create([
            'product' => 'Admin WP',
            'view' => 'Cars - Makes',
            'test' => 'Search makes',
            'release_version' => '20.0',
            'priority' => 'L',
            'created_by' => $user->email,
        ]);

        foreach ([$first, $first, $second, $second, $second] as $case) {
            QaTestRun::query()->create([
                'test_id' => $case->test_id,
                'is_passed' => true,
                'tester' => $user->email,
                'created_by' => $user->email,
            ]);
        }

        $this->actingAs($user)->get('/admin/qa')
            ->assertOk()
            ->assertSee('Quality Assurance Dashboard')
            ->assertSee('Test count')
            ->assertSee('Subviews')
            ->assertSee('Total Cases: 2')
            ->assertSee('1 - 1 of 1')
            ->assertSee('opacity: 1')
            ->assertSee('Add case')
            ->assertSee('QA - Test Case')
            ->assertSee('Feedback')
            ->assertSee('Video Url (Optional)')
            ->assertSee('Passed?')
            ->assertSee('Upload photo')
            ->assertSee('Send')
            ->assertDontSee('Search makes');

        $this->actingAs($user)->get('/admin/qa?product=__all__')
            ->assertOk()
            ->assertSee('1 - 2 of 2')
            ->assertSee('Search makes')
            ->assertSee('Filter catalog');

        $this->actingAs($user)->get('/admin/qa?product=__all__&release_version=20.0&top_view=Parts&from='.now()->toDateString().'&to='.now()->toDateString())
            ->assertOk()
            ->assertSee('Total Cases: 1')
            ->assertSee('Filter catalog');

        $this->actingAs($user)->get('/admin/qa?product=__all__&lang=ar')
            ->assertOk()
            ->assertSee('لوحة ضمان الجودة')
            ->assertSee('إجمالي الحالات:');
    }

    public function test_popup_run_accepts_evidence_video_and_feedback_and_enforces_limits(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $case = QaTestCase::query()->create([
            'product' => 'wDirect',
            'view' => 'Parts - List',
            'test' => 'Filter by make',
            'created_by' => $user->email,
        ]);

        $this->actingAs($user)->post('/admin/qa/'.$case->test_id.'/runs', [
            'is_passed' => '1',
            'remark' => 'Looks good',
            'vid_url' => 'https://example.com/recording',
            'evidence' => UploadedFile::fake()->image('proof.png', 10, 10),
        ])->assertRedirect();

        $run = QaTestRun::query()->firstOrFail();
        $this->assertTrue($run->is_passed);
        $this->assertSame('Looks good', $run->remark);
        $this->assertSame('https://example.com/recording', $run->vid_url);
        $this->assertSame($user->email, $run->tester);
        $this->assertNotNull($run->file_name);
        Storage::disk('public')->assertExists('qa-evidence/'.$run->file_name);
        $this->assertDatabaseHas('qa_test_logs', ['method' => 'addTest', 'account' => $user->email]);

        $this->actingAs($user)->post('/admin/qa/'.$case->test_id.'/runs', [
            'is_passed' => '0',
            'remark' => 'Failed',
        ])->assertRedirect();
        $this->assertDatabaseHas('qa_test_runs', ['test_id' => $case->test_id, 'is_passed' => false, 'remark' => 'Failed']);

        $this->actingAs($user)->post('/admin/qa/'.$case->test_id.'/runs', [
            'is_passed' => '1',
            'evidence' => UploadedFile::fake()->create('too-large.png', 3073, 'image/png'),
        ])->assertSessionHasErrors('evidence');

        $this->actingAs($user)->post('/admin/qa/'.$case->test_id.'/runs', [
            'is_passed' => '1',
            'evidence' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('evidence');
    }
}
