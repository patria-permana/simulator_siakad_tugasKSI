<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class CareerLinkController extends Controller
{
    public function index(): View
    {
        return view('auth.careerlink', [
            'url' => config('siakad.careerlink_url'),
        ]);
    }
}
