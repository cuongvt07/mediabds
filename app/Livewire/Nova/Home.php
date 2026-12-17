<?php

namespace App\Livewire\Nova;

use Livewire\Component;

class Home extends Component
{
    public function render()
    {
        return view('livewire.nova.home')
            ->layout('components.layouts.nova', ['title' => 'Tổng quan']);
    }
}
