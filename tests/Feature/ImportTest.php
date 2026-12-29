<?php

namespace Tests\Feature;

use App\Enums\Confidence;
use App\Enums\LivingStatus;
use App\Models\Change;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = 'record_id,name,sex,parent_id,other_parent_id,linked_spouse_ids,confirmed_spouse_ids,marked_late,other_spelling,source';

    private function csv(string ...$rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'family');
        file_put_contents($path, "\u{FEFF}".implode("\n", [self::HEAD, ...$rows]));

        return $path;
    }

    private function family(): string
    {
        // The child comes before the parents, as happens in real lists.
        return $this->csv('3,Aliyu,m,1,2,,,,Ali,Told by Audu', '1,Musa,m,,,2,,yes,,', '2,"Hauwa, Ladi",f,,,,1,,,');
    }

    public function test_it_loads_people_parents_marriages_and_sources(): void
    {
        $this->artisan('family:import', ['file' => $this->family()])->assertSuccessful();

        $child = Person::firstWhere('record_no', 3);
        $this->assertSame(['father' => 'Musa', 'mother' => 'Hauwa, Ladi'], $child->parents->sortBy('record_no')->mapWithKeys(fn ($p) => [$p->pivot->role => $p->name])->all());
        $this->assertSame(1, Marriage::count());
        $this->assertSame(Confidence::Confirmed, Marriage::first()->confidence);
        $this->assertSame(LivingStatus::Late, Person::firstWhere('record_no', 1)->living_status);
        $this->assertSame(LivingStatus::Unknown, $child->living_status);
        $this->assertSame('Told by Audu', $child->citations()->with('source')->first()->source->title);
        $this->assertSame([3], Person::search('ali')->pluck('record_no')->all());
    }

    public function test_check_writes_nothing(): void
    {
        $this->artisan('family:import', ['file' => $this->family(), '--check' => true])->expectsOutputToContain('3 new people')->assertSuccessful();
        $this->assertSame(0, Person::count());
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $this->artisan('family:import', ['file' => $this->family()]);
        $changes = Change::count();
        $this->artisan('family:import', ['file' => $this->family()])->assertSuccessful();
        $this->artisan('family:import', ['file' => $this->family(), '--update' => true])->assertSuccessful();

        $this->assertSame([3, 2, $changes], [Person::count(), ParentLink::count(), Change::count()]);
    }

    public function test_corrections_are_kept_unless_an_update_is_asked_for(): void
    {
        $this->artisan('family:import', ['file' => $this->family()]);
        Person::firstWhere('record_no', 3)->update(['name' => 'Aliyu Haidar']);

        $this->artisan('family:import', ['file' => $this->family()])->expectsOutputToContain('1 already recorded')->assertSuccessful();
        $this->assertSame('Aliyu Haidar', Person::firstWhere('record_no', 3)->name);

        $this->artisan('family:import', ['file' => $this->family(), '--update' => true]);
        $this->assertSame('Aliyu', Person::firstWhere('record_no', 3)->name);
        $last = Change::where('action', 'updated')->latest('id')->first();
        $this->assertSame(['Aliyu Haidar', 'Aliyu'], [$last->before['name'], $last->after['name']]);
        $this->assertStringStartsWith('Import of', $last->reason);
    }

    public function test_bad_files_are_refused_whole(): void
    {
        foreach ([
            '4,Sani,m,99,,,,,,' => 'record 99, which is not',
            '4,Sani,m,4,,,,,,' => 'linked to itself',
            '3,Sani,m,,,,,,,' => 'appears twice',
            '4,,m,,,,,,,' => 'has no name',
            '4,Sani,x,,,,,,,' => 'must be m, f or empty',
            "4,Sani,m,,,,,,,\n5,Bala,m,3,4,,,,," => 'has two fathers',
            "4,Sani,m,5,,,,,,\n5,Bala,m,4,,,,,," => 'their own ancestors',
        ] as $row => $message) {
            $file = $this->csv('3,Aliyu,m,,,,,,,', ...explode("\n", $row));
            $this->artisan('family:import', ['file' => $file])->expectsOutputToContain($message)->assertFailed();
        }

        $this->assertSame(0, Person::count());
    }
}
