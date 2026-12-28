<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'products' => Product::query()->where('status', 'active')->count(),
            'orders' => Order::query()->count(),
            'customers' => User::query()->count(),
            'queued' => DB::table('jobs')->count(),
        ]);
    }
}
