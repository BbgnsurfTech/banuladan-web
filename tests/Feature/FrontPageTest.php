<?php

namespace Tests\Feature;

use App\Enums\LivingStatus;
use App\Models\Person;
use App\Models\User;
use App\Support\FrontPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class FrontPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_it_opens_before_any_name_is_recorded(): void
    {
        $this->get('/')->assertOk()->assertDontSee('class="tower"', false);
    }

    public function test_visitors_see_a_tower_for_each_branch_without_names(): void
    {
        $this->seed();
        $branches = FrontPage::load()->branches();
        $page = $this->get('/')->assertOk()->assertSee("One family, {$branches->count()} branches")->assertDontSee('Choose your family');

        $this->assertSame($branches->count(), substr_count($page->getContent(), 'class="tower"'));
        $branches->each(fn ($branch) => $page->assertDontSee('<span>'.e($branch->name), false));
    }

    public function test_members_see_the_names_and_can_choose_a_house(): void
    {
        $this->seed();
        $branch = FrontPage::load()->branches()->first();

        $this->actingAs(User::first())->get('/')->assertOk()->assertSee('Choose your family')
            ->assertSee('<span>'.e($branch->name).'</span>', false)
            ->assertSee(route('branches.show', $branch))
            ->assertSee(route('branches.show', $branch->children()->whereHas('children')->first()));
    }

    public function test_someone_waiting_sees_no_names(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $user->forceFill(['approved_at' => null])->save();

        $this->actingAs($user)->get('/')->assertOk()->assertDontSee('Choose your family')->assertSee('See your request');
    }

    public function test_the_family_can_show_branch_names_and_its_own_story(): void
    {
        $this->seed();
        $file = tempnam(sys_get_temp_dir(), 'front');
        file_put_contents($file, json_encode(['show_branch_names' => true, 'title' => ['en' => 'Our house', 'ha' => 'Gidanmu'],
            'story' => [['title' => ['en' => 'The first house'], 'text' => ['en' => '<b>How</b> it began']]]]));
        $this->artisan('family:front-page', ['file' => $file])->assertSuccessful();

        [$living, $hidden, $shown] = FrontPage::load()->branches()->take(3)->all();
        $living->update(['living_status' => LivingStatus::Living]);
        $hidden->update(['name_hidden' => true]);

        $this->get('/')->assertSee('Our house')->assertSee('The first house')->assertSee('<b>How</b> it began')
            ->assertSee('<span>'.e($shown->name).'</span>', false)
            ->assertDontSee('<span>'.e($living->name).'</span>', false)->assertDontSee('<span>'.e($hidden->name).'</span>', false);
        $this->withCookie('locale', 'ha')->get('/')->assertSee('Gidanmu')->assertSee('The first house');
    }

    public function test_a_file_the_page_cannot_show_is_refused(): void
    {
        foreach (['nonsense', '{"tittle":{"en":"x"}}', '{"title":"x"}', '{"title":{"ha":"x"}}', '{"story":"x"}', '{"story":[{"title":{"en":"x"}}]}', '{"founder":999}'] as $json) {
            try {
                FrontPage::save($json);
                $this->fail("Accepted: $json");
            } catch (InvalidArgumentException) {
                Storage::disk('local')->assertMissing(FrontPage::FILE);
            }
        }
        $this->assertSame(0, Person::count());
    }
}
