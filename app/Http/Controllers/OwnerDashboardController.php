<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OwnerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tanggal_mulai' => [
                'nullable',
                'required_with:tanggal_akhir',
                'date',
            ],
            'tanggal_akhir' => [
                'nullable',
                'required_with:tanggal_mulai',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
        ]);

        return view('owner.dashboard', [
            'tanggal_mulai' => $validated['tanggal_mulai'] ?? '',
            'tanggal_akhir' => $validated['tanggal_akhir'] ?? '',
        ]);
    }
}
