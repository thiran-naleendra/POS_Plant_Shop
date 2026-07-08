<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    public function sales(): View
    {
        return $this->placeholder('Sales', 'Review sale transactions, receipts, and customer payments.');
    }

    public function users(): View
    {
        return $this->placeholder('Users', 'Manage staff access and user accounts.');
    }

    private function placeholder(string $title, string $description): View
    {
        return view('pages.placeholder', compact('title', 'description'));
    }
}
