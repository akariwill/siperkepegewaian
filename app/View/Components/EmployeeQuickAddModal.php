<?php

namespace App\View\Components;

use App\Enums\EmploymentStatus;
use App\Models\Position;
use App\Models\WorkUnit;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class EmployeeQuickAddModal extends Component
{
    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, Position>
     */
    public $positions;

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, WorkUnit>
     */
    public $workUnits;

    /**
     * @var array<EmploymentStatus>
     */
    public array $statuses;

    public function __construct()
    {
        $this->positions = Position::query()->where('is_active', true)->orderBy('name')->get();
        $this->workUnits = WorkUnit::query()->where('is_active', true)->orderBy('name')->get();
        $this->statuses = EmploymentStatus::cases();
    }

    public function render(): View
    {
        return view('components.employee-quick-add-modal');
    }
}
