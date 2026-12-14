<?php

namespace App\Console\Commands;

use App\Models\EmailSuggestion;
use App\Models\User;
use App\Services\SubscriptionEmailParser;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;
use Webklex\PHPIMAP\ClientManager;

class FetchEmailSuggestions extends Command
{
    protected $signature = 'emails:fetch-suggestions
        {--keep : Neizdzēst apstrādātos e-pastus}
        {--days=3 : Cik dienas atpakaļ meklēt neizlasītos e-pastus}';

    protected $description = 'Nolasa pārsūtītos e-pastus un izveido abonementu ieteikumus';

    public function handle(SubscriptionEmailParser $parser): int
    {
        $cfg = config('inbox.imap');
        $days = max(1, (int) $this->option('days'));

        $client = (new ClientManager())->make([
            'host' => $cfg['host'],
            'port' => $cfg['port'],
            'encryption' => 'ssl',
            'validate_cert' => $cfg['validate_cert'],
            'username' => $cfg['username'],
            'password' => $cfg['password'],
            'protocol' => 'imap',
        ]);
        $client->timeout = 20;

        $this->line('Pieslēdzos pastkastei...');

        try {
            $client->connect();
            $folder = $client->getFolder('INBOX');

            // Tikai jaunākie neizlasītie e-pasti, vispirms tikai galvenes (ātri)
            $messages = $folder->query()
                ->unseen()
                ->since(now()->subDays($days))
                ->setFetchOrderDesc()
                ->setFetchBody(false)
                ->leaveUnread()
                ->limit(50)
                ->get();
        } catch (Throwable $e) {
            $this->error('Neizdevās nolasīt pastkasti: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->line('Atrasti neizlasīti e-pasti pēdējās ' . $days . ' dienās: ' . $messages->count());

        $local = preg_quote(Str::before(config('inbox.address'), '@'), '/');
        $created = 0;
        $skipped = 0;

        foreach ($messages as $message) {
            // Meklējam personīgo kodu adresē (abono+KODS@...)
            if (! preg_match('/' . $local . '\+([a-z0-9]{4,16})@/i', $this->recipients($message), $m)) {
                $skipped++;
                continue; // nav domāts lietotnei, neaiztiekam
            }

            $user = User::where('inbox_token', strtolower($m[1]))->first();
            if (! $user) {
                $skipped++;
                continue;
            }

            // Pilno tekstu lejupielādējam tikai šim e-pastam
            try {
                $message->parseBody();
            } catch (Throwable $e) {
                $this->warn('Neizdevās nolasīt e-pasta tekstu: ' . $e->getMessage());
                continue;
            }

            $subject = $this->text(fn () => $message->getSubject()->toString());
            $from = $this->text(fn () => $message->getFrom()->first()->full ?? '');
            $body = trim((string) $message->getTextBody());
            if ($body === '') {
                $body = (string) $message->getHTMLBody();
            }

            $data = $parser->parse($subject, $from, $body);

            $messageId = $this->text(fn () => $message->getMessageId()->toString())
                ?: sha1($subject . $from . $body);

            $suggestion = EmailSuggestion::firstOrCreate(
                ['message_id' => $messageId],
                [
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'amount' => $data['amount'],
                    'next_payment' => $data['next_payment'],
                    'sender' => $data['sender'],
                    'status' => 'pending',
                ]
            );

            if ($suggestion->wasRecentlyCreated) {
                $created++;
            }

            $this->finish($message);
        }

        $this->info("Jauni ieteikumi: {$created}. Izlaisti e-pasti (nav domāti lietotnei): {$skipped}.");

        return self::SUCCESS;
    }

    // Visas adreses, uz kurām ziņa nosūtīta
    private function recipients($message): string
    {
        $parts = [];

        try {
            foreach ($message->getTo()->all() as $address) {
                $parts[] = $address->mail ?? (string) $address;
            }
        } catch (Throwable) {
        }

        foreach (['delivered_to', 'x_original_to', 'envelope_to'] as $name) {
            try {
                if ($message->getHeader()->has($name)) {
                    $parts[] = $message->getHeader()->get($name)->toString();
                }
            } catch (Throwable) {
            }
        }

        return implode(' ', $parts);
    }

    private function text(callable $fn): string
    {
        try {
            return trim((string) $fn());
        } catch (Throwable) {
            return '';
        }
    }

    // Atzīmē kā izlasītu un (ja nav --keep) pārvieto uz miskasti
    private function finish($message): void
    {
        try {
            $message->setFlag('Seen');
        } catch (Throwable) {
        }

        if ($this->option('keep')) {
            return;
        }

        try {
            $message->delete(true, config('inbox.trash_folder'), true);
        } catch (Throwable $e) {
            $this->warn('Neizdevās pārvietot e-pastu uz miskasti: ' . $e->getMessage());
        }
    }
}