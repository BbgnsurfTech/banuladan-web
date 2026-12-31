<?php

namespace Tests\Feature;

use App\Models\ParentLink;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatedPageTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Person> */
    private array $people = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Audu has Bala and Ladi. Bala has Sani, Ladi has Kande, and Kande has Tani.
        foreach (['Audu' => null, 'Bala' => 'Audu', 'Ladi' => 'Audu', 'Sani' => 'Bala', 'Kande' => 'Ladi', 'Tani' => 'Kande'] as $name => $parent) {
            $this->people[$name] = Person::create(['record_no' => count($this->people) + 1, 'name' => $name, 'sex' => in_array($name, ['Ladi', 'Kande', 'Tani']) ? 'f' : 'm', 'position' => count($this->people)]);
            if ($parent) {
                ParentLink::create(['child_id' => $this->people[$name]->id, 'parent_id' => $this->people[$parent]->id, 'role' => $parent === 'Ladi' || $parent === 'Kande' ? 'mother' : 'father']);
            }
        }
        $user = User::factory()->create();
        $user->forceFill(['approved_at' => now()])->save();
        $this->actingAs($user);
    }

    private function between(string $first, string $second)
    {
        return $this->get('/related?first='.$this->people[$first]->id.'&second='.$this->people[$second]->id)->assertOk();
    }

    public function test_cousins_see_the_answer_the_shared_ancestor_and_both_lines(): void
    {
        $page = $this->between('Sani', 'Tani')->assertSee("Tani is Sani's niece ('yar 'yar'uwa)")->assertSee('first cousin, once removed')->assertSee("Sani is Tani's uncle (Kawu)")
            ->assertSee('They share Audu, 2 steps above Sani and 3 steps above Tani.')->assertSee('Granddaughter of Audu')
            ->assertSee('Sani is one generation above Tani.')->assertSee("Tani's mother, Kande, is Sani's first cousin.")
            ->assertDontSee('Show the other lines');
        // The other way round, the sentence stays the same.
        $this->between('Tani', 'Sani')->assertSee('Sani is one generation above Tani.')->assertSee("Tani's mother, Kande, is Sani's first cousin.");
        $this->between('Sani', 'Kande')->assertDontSee('generation above');

        $this->assertSame(2, substr_count($page->getContent(), 'class="kin end"'));
    }

    public function test_a_direct_line_is_one_column(): void
    {
        $this->between('Audu', 'Tani')->assertSee('They are on the same direct line.')->assertSee('class="alone"', false);
    }

    public function test_a_hidden_relative_stays_hidden_in_the_drawing(): void
    {
        $this->people['Kande']->update(['name_hidden' => true]);

        $this->between('Sani', 'Tani')->assertDontSee('Kande')->assertDontSee('Granddaughter of Audu')->assertSee('Name hidden');
    }
}
