<?php

namespace Tests\Feature\Edata;

use App\Models\EdataProjectFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** The «الملفات» tab on a project: attach Power BI / Excel files, download and delete them. */
class ProjectFilesTest extends EdataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        Storage::fake('local');
    }

    public function test_a_team_member_attaches_power_bi_and_excel_files_and_sees_them_in_the_tab(): void
    {
        $member = $this->staff(['manage project'], 'own');
        $project = $this->project([], [$member]);

        $this->actingAs($member)->post(route('edata.projects.files.store', $project->id), [
            'files' => [
                UploadedFile::fake()->create('تقرير المبيعات.pbix', 2048, 'application/zip'),
                UploadedFile::fake()->create('data.xlsx', 300),
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.show', [$project->id, 'tab' => 'files']));

        $files = EdataProjectFile::where('project_id', $project->id)->orderBy('id')->get();
        $this->assertCount(2, $files);
        $this->assertSame(['pbix', 'xlsx'], $files->pluck('extension')->all());
        $this->assertSame('تقرير المبيعات.pbix', $files[0]->name);
        Storage::disk('local')->assertExists($files[0]->path);
        $this->assertStringStartsWith('edata/projects/' . $project->id . '/', $files[0]->path);

        $this->get(route('projects.show', [$project->id, 'tab' => 'files']))->assertOk()
            ->assertSee('تقرير المبيعات.pbix')
            ->assertSee('data.xlsx')
            ->assertSee('Power BI');

        $download = $this->get(route('edata.projects.files.download', [$project->id, $files[0]->id]))->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));
    }

    public function test_unsafe_file_types_are_refused(): void
    {
        $project = $this->project();

        $this->actingAs($this->owner)->post(route('edata.projects.files.store', $project->id), [
            'files' => [UploadedFile::fake()->create('shell.php', 1)],
        ])->assertSessionHas('error');

        $this->assertSame(0, EdataProjectFile::where('project_id', $project->id)->count());
    }

    public function test_someone_outside_the_project_cannot_see_or_add_files(): void
    {
        $project = $this->project();
        $this->actingAs($this->owner)->post(route('edata.projects.files.store', $project->id), [
            'files' => [UploadedFile::fake()->create('model.pbix', 10)],
        ]);
        $file = EdataProjectFile::where('project_id', $project->id)->firstOrFail();

        $outsider = $this->staff(['manage project'], 'own');
        $this->actingAs($outsider)->get(route('edata.projects.files.download', [$project->id, $file->id]))->assertNotFound();
        $this->post(route('edata.projects.files.store', $project->id), [
            'files' => [UploadedFile::fake()->create('x.xlsx', 1)],
        ])->assertNotFound();
        $this->assertSame(1, EdataProjectFile::where('project_id', $project->id)->count());
    }

    public function test_only_the_uploader_or_an_editor_deletes_a_file(): void
    {
        $project = $this->project();
        $uploader = $this->staff(['manage project'], 'all');
        $other = $this->staff(['manage project'], 'all');

        $this->actingAs($uploader)->post(route('edata.projects.files.store', $project->id), [
            'files' => [UploadedFile::fake()->create('report.pbix', 10)],
        ]);
        $file = EdataProjectFile::where('project_id', $project->id)->firstOrFail();

        $this->actingAs($other)->delete(route('edata.projects.files.destroy', [$project->id, $file->id]))->assertForbidden();
        $this->get(route('projects.show', [$project->id, 'tab' => 'files']))->assertOk()
            ->assertSee('report.pbix')->assertDontSee(__('حذف الملف'));

        $this->actingAs($uploader)->delete(route('edata.projects.files.destroy', [$project->id, $file->id]))
            ->assertRedirect(route('projects.show', [$project->id, 'tab' => 'files']));
        $this->assertSame(0, EdataProjectFile::where('project_id', $project->id)->count());
        Storage::disk('local')->assertMissing($file->path);
    }
}
