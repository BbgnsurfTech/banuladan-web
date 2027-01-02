<?php

namespace Tests\Feature;

use App\Livewire\Admin\Words;
use App\Livewire\FamilyTree;
use App\Livewire\Related;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\User;
use App\Support\Kinship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KinshipTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Person> */
    private array $p = [];

    /** An invented family. Musa and Ladi have Bala, Sani and Hauwa, and four generations follow. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $family = [
            'Musa' => ['m'], 'Ladi' => ['f'],
            'Bala' => ['m', 'Musa', 'Ladi'], 'Sani' => ['m', 'Musa', 'Ladi'], 'Hauwa' => ['f', 'Musa'],
            'Kande' => ['f', 'Bala'], 'Idi' => ['m', 'Bala'], 'Tanko' => ['m', 'Sani'], 'Asabe' => ['f', 'Hauwa'],
            'Garba' => ['m', 'Idi'], 'Delu' => ['f', 'Tanko'],
            'Yusha' => ['m', 'Garba', 'Delu'],
            'Rabo' => ['m'], 'Zuwa' => ['m'],
        ];
        foreach ($family as $name => $row) {
            $this->p[$name] = Person::create(['record_no' => count($this->p) + 1, 'name' => $name, 'sex' => array_shift($row), 'position' => count($this->p)]);
            foreach ($row as $i => $parent) {
                ParentLink::create(['child_id' => $this->p[$name]->id, 'parent_id' => $this->p[$parent]->id, 'role' => $i ? 'mother' : null]);
            }
        }
        Marriage::between($this->p['Idi'], $this->p['Asabe']);
        Marriage::between($this->p['Kande'], $this->p['Rabo']);
    }

    public static function pairs(): array
    {
        return [
            ['Bala', 'Musa', 'father', 'uba'],
            ['Musa', 'Hauwa', 'daughter', "'ya"],
            ['Bala', 'Hauwa', 'sister', "'yar'uwa"],
            ['Bala', 'Tanko', 'nephew', "ɗan ɗan'uwa"],
            ['Tanko', 'Hauwa', 'aunt', "'yar'uwar uba"],
            ['Kande', 'Tanko', 'first cousin', "ɗan'uwa ta wajen kaka"],
            ['Garba', 'Tanko', 'first cousin, once removed', "ɗan'uwa ta wajen kaka, da bambancin ƙarni 1"],
            ['Garba', 'Delu', 'second cousin', "'yar'uwa ta wajen kaka, mataki na 2"],
            ['Garba', 'Musa', 'great-grandfather', 'kaka a ƙarni na 3'],
            ['Garba', 'Sani', 'great-uncle', "ɗan'uwan kaka"],
            ['Sani', 'Garba', 'great-nephew', "jikan ɗan'uwa"],
            ['Musa', 'Yusha', 'great-great-grandson', 'jika a ƙarni na 4'],
            ['Idi', 'Asabe', 'wife', 'mata'],
            ['Rabo', 'Kande', 'wife', 'mata'],
            ['Rabo', 'Musa', null, null],
        ];
    }

    public function test_cousins_of_different_generations_are_explained_through_the_elder_line(): void
    {
        $kinship = app(Kinship::class);
        [$asabe, $yusha] = [$this->p['Asabe']->id, $this->p['Yusha']->id];
        foreach ([[$asabe, $yusha], [$yusha, $asabe]] as [$a, $b]) {
            $gap = $kinship->gap($kinship->links($a, $b)[0], $a, $b);
            $this->assertSame([2, $asabe, $yusha, 'first cousin'], [$gap['apart'], $gap['elder'], $gap['younger'], $gap['term']]);
            $this->assertContains($gap['role'], ['grandfather', 'grandmother']);
        }
        $this->assertNull($kinship->gap($kinship->links($this->p['Bala']->id, $this->p['Tanko']->id)[0], $this->p['Bala']->id, $this->p['Tanko']->id));
    }

    #[DataProvider('pairs')]
    public function test_the_exact_term_for_a_relative(string $a, string $b, ?string $english, ?string $hausa): void
    {
        [$a, $b] = [$this->p[$a]->id, $this->p[$b]->id];
        $kinship = app(Kinship::class);
        if ($kinship->married($a, $b)) {
            $this->assertSame('wife (mata)', $kinship->term($a, $b));

            return;
        }
        $link = $kinship->links($a, $b)[0] ?? null;
        $this->assertSame($english, $link ? $kinship->linkTerm($link, $b) : null);
        app()->setLocale('ha');
        $this->assertSame($hausa, $link ? $kinship->linkTerm($link, $b) : null);
    }

    public static function familyWords(): array
    {
        return [
            ['Bala', 'Musa', 'father (uba)', 'uba'],
            ['Musa', 'Hauwa', "daughter ('ya)", "'ya"],
            ['Bala', 'Hauwa', "sister ('yar'uwa)", "'yar'uwa"],
            ['Tanko', 'Bala', 'uncle (Baba)', 'Baba'],
            ['Tanko', 'Hauwa', 'aunt (Gwaggo)', 'Gwaggo'],
            ['Asabe', 'Bala', 'uncle (Kawu)', 'Kawu'],
            ['Bala', 'Tanko', "nephew (ɗan ɗan'uwa)", "ɗan ɗan'uwa"],
            ['Bala', 'Asabe', "niece ('yar 'yar'uwa)", "'yar 'yar'uwa"],
            ['Kande', 'Tanko', "cousin (ɗan'uwa)", "ɗan'uwa"],
            ['Garba', 'Delu', "cousin ('yar'uwa)", "'yar'uwa"],
            // A father's cousin is an uncle, and a mother's cousin is on the mother's side.
            ['Garba', 'Tanko', 'uncle (Baba)', 'Baba'],
            ['Garba', 'Asabe', 'aunt (Gwaggo)', 'Gwaggo'],
            ['Garba', 'Sani', 'great-uncle (Kaka)', 'Kaka'],
            ['Garba', 'Musa', 'great-grandfather (Kaka)', 'Kaka'],
            ['Asabe', 'Yusha', 'great-nephew (jika)', 'jika'],
            ['Sani', 'Yusha', 'great-grandson (tattaɓa kunne)', 'tattaɓa kunne'],
            ['Musa', 'Yusha', 'great-great-grandson', 'jika a ƙarni na 4'],
            ['Idi', 'Asabe', 'wife (mata)', 'mata'],
            ['Rabo', 'Musa', null, null],
        ];
    }

    #[DataProvider('familyWords')]
    public function test_the_family_word_for_a_relative(string $a, string $b, ?string $english, ?string $hausa): void
    {
        $this->assertSame($english, app(Kinship::class)->term($this->p[$a]->id, $this->p[$b]->id));
        app()->setLocale('ha');
        $this->assertSame($hausa, app(Kinship::class)->term($this->p[$a]->id, $this->p[$b]->id));
    }

    public function test_the_family_word_when_the_record_does_not_say_man_or_woman(): void
    {
        $this->p['Tanko']->update(['sex' => null]);
        app(Kinship::class)->forget();
        $term = fn (string $a, string $b) => app(Kinship::class)->term($this->p[$a]->id, $this->p[$b]->id);
        $this->assertSame('aunt or uncle (Baba / Gwaggo)', $term('Garba', 'Tanko'));
        $this->assertSame("niece or nephew (ɗan ɗan'uwa / 'yar ɗan'uwa)", $term('Bala', 'Tanko'));
        // Garba's parent on this line is not marked either, so the side is not known and there is no word to choose.
        $this->p['Idi']->update(['sex' => null]);
        app(Kinship::class)->forget();
        $this->assertSame('aunt or uncle', $term('Garba', 'Tanko'));
    }

    public function test_an_administrator_changes_the_words(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'approved_at' => now()])->save();
        Livewire::actingAs($admin)->test(Words::class)->assertSet('words.fathers_brother', 'Baba')
            ->set('words.fathers_brother', ' Baffa ')->set('words.grandparent', '')->set('words.unknown', 'x')->call('save')->assertHasNoErrors();
        $this->assertArrayNotHasKey('unknown', config('family.words'));
        $this->assertSame('uncle (Baffa)', app(Kinship::class)->term($this->p['Tanko']->id, $this->p['Bala']->id));
        $this->assertSame('great-uncle', app(Kinship::class)->term($this->p['Garba']->id, $this->p['Sani']->id));
    }

    public function test_every_line_between_two_people_is_shown(): void
    {
        $kinship = app(Kinship::class);
        $links = $kinship->links($this->p['Yusha']->id, $this->p['Tanko']->id);
        // Yusha is Tanko's grandson through Delu, and a cousin through Garba.
        $this->assertSame([[2, 0], [4, 2]], array_map(fn ($link) => [$link['up'], $link['down']], $links));
        // Both grandparents are shared, on one line.
        $this->assertCount(1, $kinship->links($this->p['Kande']->id, $this->p['Tanko']->id));
        $this->assertCount(2, $kinship->links($this->p['Kande']->id, $this->p['Tanko']->id)[0]['shared']);
    }

    public function test_the_tree_starts_from_the_whole_family_and_a_wrong_circle_does_not_hang(): void
    {
        $kinship = app(Kinship::class);
        $this->assertSame($this->p['Musa']->id, $kinship->root());
        $this->assertEqualsCanonicalizing([$this->p['Hauwa']->id, $this->p['Asabe']->id, $this->p['Idi']->id], $kinship->house([$this->p['Hauwa']->id]));
        $this->assertTrue($kinship->close($this->p['Kande']->id, $this->p['Tanko']->id));
        $this->assertFalse($kinship->close($this->p['Garba']->id, $this->p['Delu']->id));

        ParentLink::create(['child_id' => $this->p['Musa']->id, 'parent_id' => $this->p['Yusha']->id]);
        $kinship->forget();
        $this->assertNotNull($kinship->term($this->p['Garba']->id, $this->p['Delu']->id));
        $this->assertContains($this->p['Yusha']->id, $kinship->ancestors($this->p['Garba']->id));
    }

    public function test_the_tree_and_relationship_pages(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['person_id' => $this->p['Garba']->id])->save();
        $this->actingAs($user);

        Livewire::test(FamilyTree::class)->assertSee('Musa')->assertSee('Hauwa')->assertDontSee('Asabe')
            ->call('toggle', $this->p['Hauwa']->id)->assertSee('Asabe')
            ->call('toggle', $this->p['Hauwa']->id)->assertDontSee('Asabe')
            ->call('showMe')->assertSee('Garba')->assertDontSee('Asabe')->assertSet('marked', $this->p['Garba']->id)
            ->assertSee('The founder')->assertSee('Grandchildren')
            ->set('find', $this->p['Asabe']->id)->assertSee('Asabe')->assertSet('marked', $this->p['Asabe']->id)->assertSet('find', null)
            // A name that is not next to an open one is ignored.
            ->call('toggle', $this->p['Musa']->id)->call('toggle', $this->p['Yusha']->id)->assertDontSee('Yusha');
        // Rabo married in, so the tree opens at his own line.
        Livewire::withQueryParams(['show' => $this->p['Rabo']->record_no])->test(FamilyTree::class)->assertSee('Rabo')->assertDontSee('Musa');

        // A hidden name can't be opened by guessing its number.
        $this->p['Asabe']->forceFill(['name_hidden' => true])->save();
        Livewire::test(FamilyTree::class)->set('find', $this->p['Asabe']->id)->assertNotSet('marked', $this->p['Asabe']->id);
        $this->p['Asabe']->forceFill(['name_hidden' => false])->save();

        Livewire::test(Related::class)->assertSet('first', $this->p['Garba']->id)
            ->set('second', $this->p['Delu']->id)->assertSee("Delu is Garba's cousin ('yar'uwa)")->assertSeeInOrder(['Exact English term', 'second cousin', 'The other way round', "Garba is Delu's cousin"])
            ->set('second', $this->p['Rabo']->id)->assertSee('No link found')
            ->set('second', 999999)->assertDontSee('No link found');
        $this->get('/people/'.$this->p['Delu']->record_no)->assertSee("Your cousin ('yar'uwa)");
    }
}
