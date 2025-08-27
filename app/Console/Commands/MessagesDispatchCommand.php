<?php

namespace App\Console\Commands;

use App\Repositories\MessageDeliveryRepositoryInterface;
use App\Jobs\SendMessageJob;
use Illuminate\Console\Command;

class MessagesDispatchCommand extends Command
{
   
    protected $signature = 'messages:dispatch {--dry-run}';
    protected $description = 'Dispatch pending messages to the queue (2 per 5 seconds).';

   
    public function handle(MessageDeliveryRepositoryInterface $repo): int
    {
        // QUEUE_CONNECTION=sync ise işler anında çalışır.
     
        if (config('queue.default') === 'sync') {
            $this->warn('QUEUE_CONNECTION=sync → delay uygulanmaz, işler anında çalışır. Redis/database kullanın.');
        }

        // Repository'den "pending" statüsündeki kayıtları al.
        $pending = $repo->getPending();

        // Bekleyen kayıt yoksa bilgi verip çık.
        if ($pending->isEmpty()) {
            $this->info('No pending messages.');
            return self::SUCCESS;
        }

        // Kaç kayıt kuyruğa atılacak bilgisini yaz.
        $this->info('Dispatching '.$pending->count().' messages...');

        // --dry-run seçeneği true ise işler kuyruğa gönderilmez, yalnızca plan yazdırılır.
        $dry = (bool) $this->option('dry-run');
        $i = 0;

        foreach ($pending as $delivery) {
            $delaySeconds = intdiv($i, 2) * 5;

            if ($dry) {
                $this->line(sprintf(
                    '[dry-run] will queue delivery_id=%d in %ds',
                    $delivery->id, $delaySeconds
                ));
            } else {
                // Gerçek dispatch: İş, "messages" kuyruğuna belirtilen gecikme ile bırakılır.
                SendMessageJob::dispatch($delivery->id)
                    ->delay(now()->addSeconds($delaySeconds))
                    ->onQueue('messages');
            }

            $i++;
        }

        // Duruma göre final bilgilendirmeleri yaz.
        if ($dry) {
            $this->info('Dry-run completed. No jobs were dispatched.');
        } else {
            $this->info('Done.');
            $this->info('Start worker: php artisan queue:work --queue=messages --sleep=1 --tries=3');
        }

        return self::SUCCESS;
    }
}
