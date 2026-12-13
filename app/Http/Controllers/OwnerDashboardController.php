<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\view\view;

class OwnerDashboardController extends Controller
{
    public function index(): view
    {
        return view('owner.dashboard');
    }
}
