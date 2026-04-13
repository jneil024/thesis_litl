<?php

namespace App\Http\Livewire;

use App\Models\Discussion;
use Carbon\Carbon;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\Component;

class Discussions extends Component implements HasForms
{
    use InteractsWithForms;

    public $limitPerPage = 10;
    public $disableLoadMore = false;
    public $tag;
    public $selectedSort;
    public $q;
    public $totalCount = 0;

    public function mount()
    {
        $this->q = request('q');
        $this->form->fill([
            'sort' => 'latest',
            'month' => null
        ]);
    }

    public function render()
    {
        $discussions = $this->loadData();
        return view('livewire.discussions', compact('discussions'));
    }

    public function loadMore()
    {
        $this->limitPerPage = $this->limitPerPage + 10;
    }

    protected function getFormSchema(): array
    {
        $monthOptions = $this->getMonthOptions();

        return [
            Grid::make()
                ->columns(12)
                ->schema([
                    // Sort Dropdown (left side - first)
                    Select::make('sort')
                        ->disableLabel()
                        ->disablePlaceholderSelection()
                        ->options([
                            'latest' => 'Latest',
                            'oldest' => 'Oldest',
                            'trending' => 'Trending',
                            'most-liked' => 'Most liked',
                        ])
                        ->columnSpan([
                            12,
                            'lg' => 3
                        ])
                        ->reactive()
                        ->afterStateUpdated(function () {
                            $this->loadData();
                        })
                        ->extraAttributes([
                            'class' => 'disabled:bg-slate-100'
                        ]),

                    // Empty spacer between dropdowns
                    Grid::make()
                        ->columnSpan([
                            12,
                            'lg' => 6
                        ])
                        ->extraAttributes([
                            'class' => 'hidden lg:block' // Hide on mobile, show on desktop
                        ]),

                    // Month Filter Dropdown (right side)
                    Select::make('month')
                        ->disableLabel()
                        ->placeholder('Filter by month')
                        ->options($monthOptions)
                        ->columnSpan([
                            12,
                            'lg' => 3
                        ])
                        ->reactive()
                        ->afterStateUpdated(function () {
                            $this->loadData();
                        })
                        ->extraAttributes([
                            'class' => 'disabled:bg-slate-100'
                        ])
                ])
        ];
    }

    /**
     * Generate month options for the dropdown
     */
    protected function getMonthOptions(): array
    {
        $options = [
            null => 'All time'
        ];

        // Get the earliest and latest discussion dates
        $earliestDate = Discussion::min('created_at');
        $latestDate = Carbon::now();

        if ($earliestDate) {
            $start = Carbon::parse($earliestDate)->startOfMonth();
            $end = $latestDate->copy()->startOfMonth();

            // Generate all months between earliest discussion and now
            while ($start->lte($end)) {
                $value = $start->format('Y-m');
                $label = $start->format('F Y');
                $options[$value] = $label;
                $start->addMonth();
            }

            // Reverse to show latest months first
            $options = array_reverse($options, true);
        } else {
            // Fallback to last 12 months if no discussions exist
            $currentDate = Carbon::now();
            for ($i = 0; $i < 12; $i++) {
                $date = $currentDate->copy()->subMonths($i);
                $value = $date->format('Y-m');
                $label = $date->format('F Y');
                $options[$value] = $label;
            }
        }

        return $options;
    }

    public function loadData()
    {
        $data = $this->form->getState();
        $sort = $data['sort'] ?? 'latest';
        $month = $data['month'] ?? null;

        $query = Discussion::query();

        if (!auth()->user() || !auth()->user()->hasVerifiedEmail()) {
            $query->where('is_public', true);
        }

        // Apply month filter if selected
        if ($month) {
            $yearMonth = explode('-', $month);
            if (count($yearMonth) === 2) {
                $year = $yearMonth[0];
                $monthNum = $yearMonth[1];

                $query->whereYear('created_at', $year)
                    ->whereMonth('created_at', $monthNum);
            }
        }

        if ($this->tag) {
            $query->whereHas('tags', function ($query) {
                return $query->where('tags.id', $this->tag);
            });
        }

        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                $this->selectedSort = 'Oldest discussions';
                break;
            case 'trending':
                $query->orderBy('unique_visits', 'desc')
                    ->orderBy('created_at', 'desc');
                $this->selectedSort = 'Trending discussions';
                break;
            case 'most-liked':
                $query->withCount('likes')
                    ->orderBy('likes_count', 'desc')
                    ->orderBy('created_at', 'desc');
                $this->selectedSort = 'Most liked discussions';
                break;
            case 'latest':
            default:
                $query->orderBy('created_at', 'desc');
                $this->selectedSort = 'Latest discussions';
                break;
        }

        if ($this->q) {
            $query->where(
                fn($query) => $query
                    ->where('name', 'like', '%' . $this->q . '%')
                    ->orWhere('content', 'like', '%' . $this->q . '%')
                    ->orWhereHas('tags', fn($query) => $query->where('name', 'like', '%' . $this->q . '%'))
            );
        }

        $data = $query->paginate($this->limitPerPage);
        if ($data->hasMorePages()) {
            $this->disableLoadMore = false;
        } else {
            $this->disableLoadMore = true;
        }

        $this->totalCount = $data->total();

        return $data;
    }
}