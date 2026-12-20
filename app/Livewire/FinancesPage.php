<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class FinancesPage extends Component
{
    public function render()
    {
        return view('livewire.finances-page');
    }
}
