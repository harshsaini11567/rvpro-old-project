<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use Carbon\Carbon;

class DeleteOldOrders extends Command
{

    protected $signature = 'app:delete-old-orders';
    protected $description = 'Permanently delete soft deleted orders older than 30 days';

    
    public function handle()
    {
        $date = Carbon::now()->subDays(30);

        $query = Order::onlyTrashed()->where('deleted_at', '<', $date);

        $count = $query->count(); 

        $query->forceDelete();

        $this->info("Permanently deleted {$count} old orders.");
    }

}
