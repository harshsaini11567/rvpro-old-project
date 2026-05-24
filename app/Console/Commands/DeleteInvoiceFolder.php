<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class DeleteInvoiceFolder extends Command
{
    protected $signature = 'invoices:clean';
    protected $description = 'Delete all files inside invoices folder';

    public function handle()
    {
        $path = storage_path('app/public/invoices');

        if (File::exists($path)) {
            File::cleanDirectory($path); 
            // $this->info('Invoices folder cleaned successfully.');
        } else {
            // $this->info('Invoices folder does not exist.');
        }
    }
}
