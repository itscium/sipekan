<?php

namespace App\Services;

use App\Models\FPMachine;
use App\Models\FPMachineLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Menarik log absensi dari mesin fingerprint (web service /iWsService)
 * dan menyimpannya ke tabel fp_machine_log tanpa duplikat.
 * Dipakai oleh tombol manual dan jadwal otomatis (fingerprint:sync-logs).
 */
class FingerprintSyncService
{
    /** Kunci cache untuk status penarikan terakhir (ditampilkan di halaman absensi). */
    public const STATUS_KEY = 'fingerprint:last_sync';

    /** Penanda penarikan sedang berjalan, supaya tidak dobel saat tombol ditekan berkali-kali. */
    public const RUNNING_KEY = 'fingerprint:running';

    /** Batas aman penanda (detik): jika proses terhenti di tengah jalan, penanda hilang sendiri. */
    private const RUNNING_TTL = 600;

    /** Log sebelum tanggal ini tidak pernah diambil (sama seperti sebelumnya). */
    private const EARLIEST_DATE = '2025-03-09';

    /** Ambil ulang beberapa hari terakhir untuk menangkap log yang terlambat masuk. */
    private const OVERLAP_DAYS = 7;

    private const CONNECT_TIMEOUT = 10;
    private const READ_TIMEOUT = 120;

    /**
     * Tarik log dari semua mesin.
     *
     * @param string $trigger 'otomatis' atau 'manual'
     * @return array{started_at: string, finished_at: string, trigger: string, ok: bool, inserted: int, machines: array}
     */
    public function syncAll(string $trigger = 'manual'): array
    {
        // Penarikan bisa memakan waktu > 30 detik: jangan dihentikan oleh batas waktu PHP
        // atau karena pengguna menutup halaman.
        @set_time_limit(0);
        ignore_user_abort(true);

        $started = now();
        $results = [];

        foreach (FPMachine::orderBy('id')->get() as $machine) {
            try {
                $results[] = ['machine' => $machine->location, 'ok' => true] + $this->syncMachine($machine);
            } catch (\Throwable $e) {
                Log::warning("Tarik log fingerprint {$machine->location} ({$machine->ip_address}:{$machine->port}) gagal: " . $e->getMessage());
                $results[] = [
                    'machine' => $machine->location,
                    'ok' => false,
                    'inserted' => 0,
                    'read' => 0,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $summary = [
            'started_at' => $started->toIso8601String(),
            'finished_at' => now()->toIso8601String(),
            'trigger' => $trigger,
            'ok' => collect($results)->every('ok') && count($results) > 0,
            'inserted' => collect($results)->sum('inserted'),
            'machines' => $results,
        ];

        Cache::forever(self::STATUS_KEY, $summary);
        Log::info('Tarik log fingerprint (' . $trigger . '): ' . json_encode($summary));

        return $summary;
    }

    /** Kunci penanda "sedang berjalan". false = penarikan lain masih berjalan. */
    public function tryLock(): bool
    {
        return Cache::add(self::RUNNING_KEY, now()->toIso8601String(), self::RUNNING_TTL);
    }

    public function unlock(): void
    {
        Cache::forget(self::RUNNING_KEY);
    }

    /** Waktu mulai penarikan yang sedang berjalan, atau null. */
    public static function runningSince(): ?Carbon
    {
        $at = Cache::get(self::RUNNING_KEY);
        return $at ? Carbon::parse($at) : null;
    }

    /** @return array{inserted: int, read: int, from: string} */
    public function syncMachine(FPMachine $machine): array
    {
        // Mulai dari tanggal log terakhir yang tersimpan (dikurangi beberapa hari), bukan dari awal.
        $last = FPMachineLog::where('fp_machine_id', $machine->id)->max('date');
        $from = $last
            ? Carbon::parse($last)->subDays(self::OVERLAP_DAYS)->toDateString()
            : self::EARLIEST_DATE;
        $from = max($from, self::EARLIEST_DATE);
        $today = now()->toDateString();

        // Mesin selalu mengirim seluruh riwayat; hanya baris sejak $from yang disimpan di memori.
        [$rows, $read] = $this->fetchFromMachine($machine->ip_address, (int) $machine->port, $from);

        // Kunci log yang sudah ada pada rentang ini: pin|status|datetime
        $existing = [];
        FPMachineLog::where('fp_machine_id', $machine->id)
            ->where('date', '>=', $from)
            ->select('pin', 'status', 'datetime')
            ->orderBy('id')
            ->chunk(5000, function ($chunk) use (&$existing) {
                foreach ($chunk as $r) {
                    $existing[$this->key($r->pin, $r->status, $r->datetime)] = true;
                }
            });

        $new = [];
        foreach ($rows as $r) {
            $ts = strtotime($r['datetime']);
            if ($ts === false) {
                continue;
            }
            $date = date('Y-m-d', $ts);
            if ($date < $from || $date > $today) {
                continue;
            }
            $k = $this->key($r['pin'], $r['status'], $r['datetime']);
            if (isset($existing[$k])) {
                continue;
            }
            $existing[$k] = true;
            $new[] = [
                'fp_machine_id' => $machine->id,
                'pin' => $r['pin'],
                'datetime' => $r['datetime'],
                'verified' => $r['verified'],
                'status' => $r['status'],
                'workcode' => $r['workcode'],
                'date' => $date,
                'time' => date('H:i:s', $ts),
            ];
        }

        // SQL Server membatasi 2100 parameter per kueri: 8 kolom x 200 baris = 1600.
        DB::transaction(function () use ($new) {
            foreach (array_chunk($new, 200) as $chunk) {
                FPMachineLog::insert($chunk);
            }
        });

        return ['inserted' => count($new), 'read' => $read, 'from' => $from];
    }

    private function key($pin, $status, $datetime): string
    {
        return trim((string) $pin) . '|' . trim((string) $status) . '|' . date('Y-m-d H:i:s', strtotime((string) $datetime));
    }

    /**
     * Minta semua log absensi ke mesin lewat SOAP (GetAttLog).
     * Data dibaca bertahap: hanya baris dengan tanggal >= $from yang disimpan, supaya memori tetap kecil
     * walaupun riwayat di mesin terus bertambah.
     *
     * @return array{0: array<int, array{pin: string, datetime: string, verified: string, status: string, workcode: string}>, 1: int}
     */
    private function fetchFromMachine(string $ip, int $port, string $from): array
    {
        $conn = @fsockopen($ip, $port, $errno, $errstr, self::CONNECT_TIMEOUT);
        if (!$conn) {
            throw new \RuntimeException("Server SIPekan tidak bisa menjangkau mesin di {$ip}:{$port} ({$errstr}). "
                . 'Jika mesin bisa dibuka dari jaringan kantor, minta tim jaringan membuka akses dari server SIPekan ke mesin ini.');
        }
        stream_set_timeout($conn, self::READ_TIMEOUT);

        $soap = '<GetAttLog><ArgComKey xsi:type="xsd:integer">0</ArgComKey>'
            . '<Arg><PIN xsi:type="xsd:integer">ALL</PIN></Arg></GetAttLog>';
        fwrite($conn, "POST /iWsService HTTP/1.0
Content-Type: text/xml
Content-Length: "
            . strlen($soap) . "

" . $soap . "
");

        $rows = [];
        $read = 0;
        $pending = '';
        $isAttLog = false;
        while (!feof($conn)) {
            $chunk = fread($conn, 65536);
            if ($chunk === false || $chunk === '') {
                if (stream_get_meta_data($conn)['timed_out']) {
                    fclose($conn);
                    throw new \RuntimeException("Mesin {$ip}:{$port} berhenti menjawab di tengah pengiriman data (lebih dari "
                        . self::READ_TIMEOUT . ' detik). Coba lagi beberapa saat lagi.');
                }
                if ($chunk === false) {
                    break;
                }
                continue;
            }
            $pending .= $chunk;
            if (!$isAttLog && stripos($pending, '<GetAttLogResponse>') !== false) {
                $isAttLog = true;
            }

            // Ambil semua <Row> yang sudah lengkap, sisakan potongan terakhir untuk putaran berikutnya
            $lastClose = strrpos($pending, '</Row>');
            if ($lastClose === false) {
                continue;
            }
            $complete = substr($pending, 0, $lastClose + 6);
            $pending = substr($pending, $lastClose + 6);
            preg_match_all('/<Row>(.*?)<\/Row>/s', $complete, $m);
            foreach ($m[1] as $row) {
                $read++;
                $datetime = $this->tag($row, 'DateTime');
                $pin = $this->tag($row, 'PIN');
                if ($pin === '' || $datetime === '' || substr($datetime, 0, 10) < $from) {
                    continue;
                }
                $rows[] = [
                    'pin' => $pin,
                    'datetime' => $datetime,
                    'verified' => $this->tag($row, 'Verified'),
                    'status' => $this->tag($row, 'Status'),
                    'workcode' => $this->tag($row, 'WorkCode'),
                ];
            }
        }
        fclose($conn);

        if (!$isAttLog && stripos($pending, '<GetAttLogResponse>') === false) {
            throw new \RuntimeException("Mesin {$ip}:{$port} menjawab, tetapi tidak mengirim data absensi. "
                . 'Periksa port di data mesin (web service biasanya port 80, bukan 4370).');
        }
        return [$rows, $read];
    }

    private function tag(string $xml, string $name): string
    {
        return preg_match("/<{$name}>(.*?)<\/{$name}>/s", $xml, $m) ? trim($m[1]) : '';
    }

    /** Jadwal penarikan berikutnya: Senin–Jumat pukul 09.00 WIB. */
    public static function nextRun(): Carbon
    {
        $next = now()->setTime(9, 0);
        if (now()->gte($next)) {
            $next->addDay();
        }
        while ($next->isWeekend()) {
            $next->addDay();
        }
        return $next;
    }
}
