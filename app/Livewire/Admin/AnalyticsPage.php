<?php

namespace App\Livewire\Admin;

use App\Models\Person;
use App\Support\Analytics;
use App\Support\Kinship;
use App\Support\Report\Pdf;
use App\Support\Report\Sheet;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/** Charts of the family and of the use of the site, with filters. The same report can be taken away as PDF or Excel. */
class AnalyticsPage extends Component
{
    use ForAdmins;

    /** The record number of the person whose descendants are counted. */
    #[Url(as: 'family')]
    public ?int $head = null;

    #[Url]
    public string $sex = '';

    #[Url]
    public string $living = '';

    #[Url]
    public int $from = 0;

    #[Url]
    public int $to = 0;

    #[Url]
    public string $period = '365';

    /** The name chosen in the search box. */
    public ?int $find = null;

    public string $problem = '';

    public function updatedFind(?int $id): void
    {
        if ($id) {
            $this->go($id);
        }
        $this->find = null;
    }

    public function go(?int $id = null): void
    {
        $this->head = $id ? Person::findOrFail($id)->record_no : null;
        // "Children" of one person are another generation than those of the next.
        $this->reset('from', 'to');
    }

    public function everything(): void
    {
        $this->reset('head', 'sex', 'living', 'from', 'to', 'period');
    }

    public function pdf()
    {
        return $this->take('pdf', fn (Analytics $analytics) => Pdf::make($analytics));
    }

    public function excel()
    {
        return $this->take('xlsx', fn (Analytics $analytics) => Sheet::make($analytics));
    }

    private function take(string $ending, callable $make)
    {
        if (! extension_loaded('gd')) {
            $this->problem = __('The report cannot be made yet, because PHP has no "gd" extension. Switch it on in cPanel, Select PHP Version, Extensions.');

            return null;
        }
        try {
            $file = $make($this->analytics());
        } catch (Throwable $e) {
            report($e);
            $this->problem = __('The report could not be made. Try again, or choose a smaller part of the family.');

            return null;
        }
        $this->done = __('The report is ready. Look in your downloads.');

        return response()->streamDownload(fn () => print ($file), 'analytics-'.now()->timezone(config('family.timezone'))->format('Y-m-d').'.'.$ending);
    }

    private function analytics(): Analytics
    {
        $head = $this->head ? Person::where('record_no', $this->head)->first() : null;

        return new Analytics(app(Kinship::class), $head,
            in_array($this->sex, ['m', 'f', 'u'], true) ? $this->sex : '',
            in_array($this->living, ['late', 'other'], true) ? $this->living : '',
            max(0, $this->from), max(0, $this->to),
            in_array($this->period, ['30', '365'], true) ? $this->period : '');
    }

    public function render()
    {
        $analytics = $this->analytics();
        $kinship = app(Kinship::class);
        // The way back up, from the first forefather to the chosen person.
        $line = $analytics->head ? $kinship->line($analytics->head->id, $kinship->root()) : [];
        $people = Person::whereIn('id', $line)->get()->keyBy('id');

        return view('livewire.admin.analytics', [
            'analytics' => $analytics,
            'line' => array_map(fn (int $id) => $people[$id], $line),
            'sections' => $analytics->report()['sections'],
            'generations' => collect($analytics->generations())->mapWithKeys(fn (int $number) => [$number => $analytics->generation($number)])->all(),
        ])->title(__('Analytics'));
    }
}
