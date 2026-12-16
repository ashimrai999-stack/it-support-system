<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function admin()
    {
        return view('dashboards.admin');
    }

    public function technician()
    {
        return view('dashboards.technician');
    }

    public function requester()
    {
        return view('dashboards.requester');
    }
}