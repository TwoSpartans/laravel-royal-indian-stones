<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\ServedUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ApplicationsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-26 13:00:00');
    }

    protected function tearDown(): void
    {
        File::delete($this->undoFile());
        Project::query()->pluck('image')->each(fn (string $image) => app(ServedUpload::class)->delete($image));
        parent::tearDown();
    }

    public function test_the_page_makes_no_claim_about_delivered_projects(): void
    {
        $this->project(['title' => 'Beige building', 'caption' => 'Dholpur beige sandstone, exterior wall cladding']);

        $this->get('/project-gallery')->assertOk()
            ->assertSee('<title>Applications | Royal Indian Stones</title>', false)
            ->assertSee('<h1>Where our stones are used</h1>', false)
            ->assertSee('Dholpur beige sandstone, exterior wall cladding')
            ->assertDontSee('Project Gallery')
            ->assertDontSee('delivered');
    }

    public function test_a_hidden_photo_and_a_client_project_without_permission_are_not_public(): void
    {
        $this->project(['title' => 'Hidden photo', 'is_published' => false]);
        $this->project(['title' => 'Unconfirmed client', 'image' => 'assets/img/projects/jodhpur-beige-sandstone-building-project-uses.jpg', 'is_client_project' => true, 'country' => 'Norway']);
        $this->project(['title' => 'Plain photo', 'country' => 'Norway']);

        $this->get('/project-gallery')->assertOk()->assertSee('Plain photo')->assertDontSee('Hidden photo')->assertDontSee('Unconfirmed client')->assertDontSee('Norway');
        $this->get('/sitemap-images.xml')->assertOk()->assertDontSee('jodhpur-beige-sandstone-building-project-uses.jpg');
    }

    public function test_a_client_project_with_permission_shows_only_the_details_that_are_filled_in(): void
    {
        $this->project(['title' => 'Town library', 'is_client_project' => true, 'client_permission_received' => true, 'stone' => 'Kandla Grey <sandstone>', 'country' => 'Norway']);

        $this->get('/project-gallery')->assertOk()
            ->assertSee('<dt>Stone</dt><dd>Kandla Grey &lt;sandstone&gt;</dd>', false)
            ->assertSee('<dt>Country</dt><dd>Norway</dd>', false)
            ->assertDontSee('<dt>Area</dt>', false);
    }

    public function test_admin_cannot_show_a_client_project_before_the_permission_is_ticked(): void
    {
        $this->actingAs(User::factory()->create());
        $details = [
            'title' => 'Oslo Example School', 'caption' => 'Kandla grey sandstone, honed, paving', 'alt' => 'Grey stone paving in a yard',
            'stone' => 'Kandla grey sandstone', 'is_client_project' => '1', 'is_published' => '1',
            'photo' => UploadedFile::fake()->image('oslo-example-school.jpg', 800, 600),
        ];

        $this->post('/admin/projects', $details)->assertSessionHasErrors('client_permission_received');
        $this->assertSame(0, Project::query()->count());

        $this->post('/admin/projects', [...$details, 'photo' => UploadedFile::fake()->image('oslo-example-school.jpg', 800, 600), 'client_permission_received' => '1'])->assertSessionHasNoErrors();
        $project = Project::query()->sole();
        $this->assertMatchesRegularExpression('#^storage/projects/kandla-grey-sandstone-[a-z0-9]{8}\.jpg$#', $project->image);
        $this->get('/project-gallery')->assertOk()->assertSee('Oslo Example School');
    }

    public function test_a_new_photo_stays_hidden_and_its_file_is_replaced_and_removed(): void
    {
        $this->actingAs(User::factory()->create());
        $details = ['title' => 'Grey wall', 'caption' => 'Grey slate, split, wall cladding', 'alt' => 'Wall in grey slate'];

        $this->post('/admin/projects', $details)->assertSessionHasErrors('photo');
        $this->post('/admin/projects', [...$details, 'photo' => UploadedFile::fake()->create('page.html', 5, 'text/html')])->assertSessionHasErrors('photo');
        $this->post('/admin/projects', [...$details, 'photo' => UploadedFile::fake()->image('a.jpg', 800, 600)])->assertSessionHasNoErrors();

        $project = Project::query()->sole();
        $first = storage_path('app/public/'.substr($project->image, 8));
        $this->assertFileExists($first);
        $this->assertSame([800, 600], [(int) $project->width, (int) $project->height]);
        $this->get('/project-gallery')->assertDontSee('Grey wall');

        $this->put('/admin/projects/'.$project->id, [...$details, 'is_published' => '1', 'photo' => UploadedFile::fake()->image('b.jpg', 640, 480)])->assertSessionHasNoErrors();
        $second = storage_path('app/public/'.substr($project->refresh()->image, 8));
        $this->assertFileDoesNotExist($first);
        $this->assertFileExists($second);
        $this->get('/project-gallery')->assertSee('Grey wall');

        $this->delete('/admin/projects/'.$project->id)->assertRedirect('/admin/projects');
        $this->assertFileDoesNotExist($second);
    }

    public function test_admin_changes_the_order_of_the_photos(): void
    {
        $first = $this->project(['title' => 'First', 'position' => 0]);
        $second = $this->project(['title' => 'Second', 'position' => 1]);
        $this->actingAs(User::factory()->create());

        $this->post('/admin/projects/reorder', ['id' => $second->id, 'direction' => 'up'])->assertSessionHas('status');
        $this->post('/admin/projects/reorder', ['id' => $second->id, 'direction' => 'up'])->assertSessionMissing('error');

        $this->assertSame([1, 0], [(int) $first->refresh()->position, (int) $second->refresh()->position]);
        $this->get('/admin/projects')->assertOk()->assertSeeInOrder(['Second', 'First']);
    }

    public function test_only_a_site_admin_can_change_the_photos(): void
    {
        $this->post('/admin/projects')->assertRedirect('/admin/login');

        $visitor = User::factory()->create();
        $visitor->forceFill(['is_site_admin' => false])->save();
        $this->actingAs($visitor)->get('/admin/projects')->assertForbidden();
    }

    public function test_the_command_gives_plain_captions_hides_the_doubtful_photos_and_can_be_undone(): void
    {
        $old = 'assets/img/projects/jaisalmer-yellow-limestone-installation-in-iran-scahool-project.jpg';
        $school = $this->project(['title' => 'Wall Cladding Project', 'lightbox' => $old, 'alt' => 'installation-school-project']);
        $doubtful = $this->project(['title' => 'Jodhpur Pink Project', 'lightbox' => 'assets/img/projects/jodhpur-beige-sandstone-building-project-uses.jpg']);

        $this->artisan('content:describe-applications', ['--dry-run' => true])->expectsOutputToContain('Nothing was saved.')->assertSuccessful();
        $this->assertSame('Wall Cladding Project', $school->refresh()->title);

        $this->artisan('content:describe-applications')
            ->expectsConfirmation('Have you made a database backup, and do you want to save these 5 changes?', 'yes')
            ->assertSuccessful();
        $this->assertSame('Jaisalmer yellow limestone, cut to size, exterior wall cladding', $school->refresh()->caption);
        $this->assertFileExists(public_path($school->lightbox));
        $this->assertFalse($doubtful->refresh()->is_published);
        $this->get('/project-gallery')->assertOk()->assertDontSee('school')->assertDontSee('iran-')->assertDontSee('Jodhpur Pink Project');

        $this->artisan('content:describe-applications', ['--restore' => $this->undoFile()])->assertSuccessful();
        $this->assertSame($old, $school->refresh()->lightbox);
        $this->assertTrue($doubtful->refresh()->is_published);
    }

    public function test_the_old_photo_addresses_redirect_to_the_renamed_files(): void
    {
        $this->get('/assets/img/projects/jaisalmer-yellow-limestone-installation-in-iran-scahool-project.jpg')
            ->assertMovedPermanently()
            ->assertRedirect('/assets/img/projects/jaisalmer-yellow-limestone-exterior-wall-cladding.jpg');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function project(array $values = []): Project
    {
        return Project::query()->create([
            'title' => 'Stone wall',
            'image' => 'assets/img/projects/dholpur-beige-sandstone-wall-cladding-building-project.jpg',
            'alt' => 'Stone wall',
            'caption' => 'Sandstone wall',
            'position' => 0,
            ...$values,
        ])->refresh();
    }

    private function undoFile(): string
    {
        return storage_path('app/private/content-fixes/applications-20261226-130000.json');
    }
}
