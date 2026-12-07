<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendSubscriptionReminders extends Command
{
    protected $signature = 'subscriptions:send-reminders';

    protected $description = 'Nosūta e-pastu pirms abonementa norakstīšanas';

    public function handle(): int
    {
        $sent = 0;

        Subscription::with('user')->each(function (Subscription $s) use (&$sent) {
            // Atgādinājuma diena: norakstīšanas datums mīnus izvēlētās dienas
            $target = now()->addDays($s->remind_days_before)->toDateString();

            if ($s->next_payment->toDateString() !== $target || ! $s->user) {
                return;
            }

            $amount = number_format((float) $s->amount, 2, ',', '');
            $date = $s->next_payment->format('d.m.Y.');
            $days = $s->remind_days_before;

            $body = "Sveiki!\n\n"
                . "Jūsu abonements \"{$s->name}\" ({$amount} €) tiks norakstīts {$date} "
                . "(pēc {$days} d.).\n\n"
                . "Ja vairs neizmantojat šo abonementu, vēl ir laiks to atcelt.\n\n"
                . "Abono";

            Mail::raw($body, function ($message) use ($s, $date) {
                $message->to($s->user->email)
                    ->subject("Atgādinājums: {$s->name} tiks atjaunots {$date}");
            });

            $sent++;
        });

        $this->info("Nosūtīti atgādinājumi: {$sent}");

        return self::SUCCESS;
    }
}