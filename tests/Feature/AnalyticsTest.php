<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\AnalyticsPage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\User;
use App\Support\Analytics;
use App\Support\Kinship;
use App\Support\Report\Pdf;
use App\Support\Report\Sheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Person> */
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $family = [
            'Musa' => ['m', 'late'], 'Bala' => ['m', 'late', 'Musa'], 'Hauwa' => ['f', 'late', 'Musa'],
            'Kande' => ['f', null, 'Bala'], 'Idi' => ['m', null, 'Bala'], 'Malam Idi' => ['m', null, 'Hauwa'], '=1+1' => [null, null, 'Idi'],
            'Rabo' => ['m', null],
        ];
        foreach ($family as $name => [$sex, $living]) {
            $this->p[$name] = Person::create(array_filter(['record_no' => count($this->p) + 1, 'name' => $name, 'sex' => $sex, 'living_status' => $living, 'position' => count($this->p)], fn ($value) => $value !== null));
            if ($parent = $family[$name][2] ?? null) {
                ParentLink::create(['child_id' => $this->p[$name]->id, 'parent_id' => $this->p[$parent]->id]);
            }
        }
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
    }

    private function analytics(?string $head = null, ...$filters): Analytics
    {
        return new Analytics(app(Kinship::class), $head ? $this->p[$head] : null, ...$filters);
    }

    private function tiles(Analytics $analytics): array
    {
        return array_column($analytics->report()['sections'][0]['tiles'], 1, 0);
    }

    private function chart(Analytics $analytics, string $title): array
    {
        $chart = collect($analytics->report()['sections'])->flatMap(fn ($section) => $section['charts'])->firstWhere('title', $title);

        return collect($chart['rows'])->mapWithKeys(fn ($row) => [$row['label'] => $row['values']])->all();
    }

    public function test_the_whole_family_is_counted(): void
    {
        $all = $this->analytics();
        $tiles = $this->tiles($all);
        $this->assertSame(['8', '5', '2', '4'], [$tiles['Names'], $tiles['Male'], $tiles['Female'], $tiles['Generations']]);
        $this->assertSame(['Generation 1' => [1, 0, 0], 'Generation 2' => [1, 1, 0], 'Generation 3' => [2, 1, 0], 'Generation 4' => [0, 0, 1], 'Outside this line' => [1, 0, 0]], $this->chart($all, 'People in each generation'));
        $this->assertSame(['Bala' => [4], 'Hauwa' => [2]], $this->chart($all, 'Houses of the family'));
        $this->assertSame(['Late' => [3]], array_intersect_key($this->chart($all, 'Living and late'), ['Late' => 1]));
        // A title before a name is not a name.
        $this->assertSame(['Idi' => [2]], $this->chart($all, 'Most common names of men'));
    }

    public function test_children_and_grandchildren_of_one_person(): void
    {
        $tiles = $this->tiles($this->analytics('Musa'));
        $this->assertSame(['6', '2', '3', '3'], [$tiles['Descendants'], $tiles['Children'], $tiles['Grandchildren'], $tiles['Generations']]);
        $this->assertSame([0, 0, 1], $this->chart($this->analytics('Musa'), 'People in each generation')['Great-grandchildren']);
    }

    public function test_the_filters(): void
    {
        $this->assertSame('2', $this->tiles($this->analytics(null, 'f'))['Names']);
        $this->assertSame('3', $this->tiles($this->analytics(null, '', 'late'))['Names']);
        $this->assertSame('5', $this->tiles($this->analytics(null, '', 'other'))['Names']);
        $this->assertSame('5', $this->tiles($this->analytics(null, '', '', 2, 3))['Names']);
        $this->assertSame('1', $this->tiles($this->analytics('Bala', 'f'))['Descendants']);
    }

    public function test_the_page_with_its_filters(): void
    {
        Livewire::test(AnalyticsPage::class)->assertOk()->assertSee('Houses of the family')
            ->set('find', $this->p['Bala']->id)->assertSet('head', 2)->assertSet('find', null)->assertSee('Families of the children')
            ->set('sex', 'f')->assertOk()->set('sex', 'nonsense')->assertOk()->set('period', '30')->assertOk()
            ->call('everything')->assertSet('head', null)->assertSee('Houses of the family');
        $this->get('/admin/analytics?family=999&from=40')->assertOk();
    }

    public function test_only_administrators_see_it(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Custodian, 'person_id' => $this->p['Bala']->id]));
        $this->get('/admin/analytics')->assertForbidden();
        Livewire::test(AnalyticsPage::class)->assertForbidden();
    }

    public function test_the_report_as_pdf_in_every_language(): void
    {
        foreach (['en', 'ha', 'ha-Arab'] as $locale) {
            app()->setLocale($locale);
            $this->assertStringStartsWith('%PDF-', Pdf::make($this->analytics()));
        }
        app()->setLocale('en');
        Livewire::test(AnalyticsPage::class)->call('pdf')->assertFileDownloaded()->assertDispatched('told', good: true);
    }

    public function test_the_report_as_excel(): void
    {
        File::put($path = tempnam(sys_get_temp_dir(), 'report'), Sheet::make($this->analytics('Idi')));
        $book = IOFactory::createReader('Xlsx')->setIncludeCharts(true)->load($path);
        File::delete($path);
        $this->assertSame(['Report', 'Numbers'], $book->getSheetNames());
        $this->assertGreaterThan(4, $book->getSheet(0)->getChartCount());

        // A name that looks like a formula stays a name.
        $cells = collect($book->getSheet(1)->toArray(null, false, false))->flatten()->filter()->values();
        $this->assertContains('=1+1', $cells);
        $this->assertSame([], collect($book->getSheet(1)->getCellCollection()->getCoordinates())->filter(fn ($at) => $book->getSheet(1)->getCell($at)->isFormula())->all());
        Livewire::test(AnalyticsPage::class)->call('excel')->assertFileDownloaded();
    }
}
