<?php

namespace Database\Seeders;

use App\Models\Burung;
use App\Models\Event;
use App\Models\KategoriLomba;
use App\Models\Pendaftaran;
use App\Models\Penilaian;
use App\Models\User;
use App\Services\ScoringEngineService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic Solo Raya contest data:
     * - 2 Admins (ADM-001, ADM-002)
     * - 10 Dewan Juri (JUR-001 .. JUR-010)
     * - 60 Peserta (PST-001 .. PST-060)
     * - Aturan ketat: 1 user maks 1 burung per kategori, semua nama burung unik di tiap kategori
     * - Penilaian realistis kelipatan 0.5 (mis. 92, 92.5, 93, 94.5)
     * - 5 Events di Area Solo Raya (Finished, Ongoing, Fresh Ongoing, 2 Upcoming)
     */
    public function run(): void
    {
        DB::transaction(function () {
            $passwordHash = Hash::make('password');
            $scoringService = new ScoringEngineService;

            // =====================================================================
            // 1. ADMINS (2 User)
            // =====================================================================
            User::firstOrCreate(['email' => 'admin@kicauscore.com'], [
                'kode_id' => 'ADM-001',
                'name' => 'Administrator KicauScore',
                'phone' => '081234567890',
                'password' => $passwordHash,
                'role' => 'admin',
            ]);

            User::firstOrCreate(['email' => 'panitia@kicauscore.com'], [
                'kode_id' => 'ADM-002',
                'name' => 'Panitia & Operator Lapangan',
                'phone' => '081234567891',
                'password' => $passwordHash,
                'role' => 'admin',
            ]);

            // =====================================================================
            // 2. DEWAN JURI (10 User)
            // =====================================================================
            $juriData = [
                ['kode_id' => 'JUR-001', 'name' => 'Budi Santoso', 'email' => 'juri1@kicauscore.com', 'phone' => '081298765431'],
                ['kode_id' => 'JUR-002', 'name' => 'Hendra Wijaya', 'email' => 'juri2@kicauscore.com', 'phone' => '081298765432'],
                ['kode_id' => 'JUR-003', 'name' => 'Agus Pratama', 'email' => 'juri3@kicauscore.com', 'phone' => '081298765433'],
                ['kode_id' => 'JUR-004', 'name' => 'Slamet Riyadi', 'email' => 'juri4@kicauscore.com', 'phone' => '081298765434'],
                ['kode_id' => 'JUR-005', 'name' => 'Joko Susilo', 'email' => 'juri5@kicauscore.com', 'phone' => '081298765435'],
                ['kode_id' => 'JUR-006', 'name' => 'Eko Wahyudi', 'email' => 'juri6@kicauscore.com', 'phone' => '081298765436'],
                ['kode_id' => 'JUR-007', 'name' => 'Dedi Kurniawan', 'email' => 'juri7@kicauscore.com', 'phone' => '081298765437'],
                ['kode_id' => 'JUR-008', 'name' => 'Wahyu Hidayat', 'email' => 'juri8@kicauscore.com', 'phone' => '081298765438'],
                ['kode_id' => 'JUR-009', 'name' => 'Arif Budiman', 'email' => 'juri9@kicauscore.com', 'phone' => '081298765439'],
                ['kode_id' => 'JUR-010', 'name' => 'Bambang Setiawan', 'email' => 'juri10@kicauscore.com', 'phone' => '081298765440'],
            ];

            $juris = [];
            foreach ($juriData as $jd) {
                $juris[] = User::firstOrCreate(['email' => $jd['email']], [
                    'kode_id' => $jd['kode_id'],
                    'name' => $jd['name'],
                    'phone' => $jd['phone'],
                    'password' => $passwordHash,
                    'role' => 'juri',
                ]);
            }

            // =====================================================================
            // 3. PESERTA (60 User) & BURUNG UNIK
            // =====================================================================
            $pesertaNames = [
                'Ahmad Fauzi', 'Bambang Sutrisno', 'Hendra Gunawan', 'Dimas Prasetyo', 'Rizky Ramadhan',
                'Fajar Nugroho', 'Bayu Setiawan', 'Aditya Pratama', 'Ilham Hidayat', 'Teguh Wibowo',
                'Wahyu Utomo', 'Danang Kurniawan', 'Rian Saputra', 'Arif Rahman', 'Galih Permana',
                'Bagus Pamungkas', 'Indra Lesmana', 'Yoga Pratama', 'Faisal Akbar', 'Doni Prasetya',
                'Sigit Purnomo', 'Gilang Ramadhan', 'Radit Kusuma', 'Irfan Hakim', 'Sandy Firmansyah',
                'Deni Iskandar', 'Aldi Maulana', 'Lukman Hakim', 'Yudi Hermawan', 'Agus Salim',
                'Hendri Syahputra', 'Farhan Fauzan', 'Kevin Sanjaya', 'Tommy Sugiarto', 'Dian Anggoro',
                'Satria Wibisono', 'Reza Pahlevi', 'Aris Munandar', 'Rahmat Basuki', 'Firman Utina',
                'Bagas Kara', 'Candra Wijaya', 'Darmawan Putra', 'Eka Saputra', 'Feri Irawan',
                'Guntur Soekarno', 'Hadi Pranoto', 'Imam Syafii', 'Jihan Pratama', 'Kurnia Sandi',
                'Lutfi Hakim', 'Maulana Malik', 'Naufal Azhar', 'Oki Setiawan', 'Pandu Winata',
                'Qomarul Huda', 'Rendra Kusuma', 'Surya Saputra', 'Taufik Hidayat', 'Umar Bakri',
            ];

            $baseNames = [
                'Samurai', 'Halilintar', 'Raja Laut', 'Badai Selatan', 'Siluman Kera',
                'Panglima', 'Dewa Ruci', 'Black Pearl', 'Krakatau', 'Petir',
                'Bimasakti', 'Green Monster', 'Zamrud', 'Hulk Mania', 'Super Green',
                'Raja Jamtrok', 'Topeng Ijo', 'Garuda Hijau', 'Pendekar Hitam', 'Black Diamond',
                'Pangeran Hitam', 'Satria Bergitar', 'Singo Edan', 'Golden Boy', 'Ratu Ngepet',
                'Bella Vista', 'Super Sonic', 'Ken Arok', 'Yellow Star', 'Bintang Kejora',
                'Dewa Mabuk', 'Red Dragon', 'Rajawali Emas', 'Gatotkaca', 'Werkudara',
                'Arjuna', 'Nakula', 'Sadewa', 'Krisna', 'Wisanggeni',
                'Jayabaya', 'Ronggolawe', 'Senopati', 'Adipati', 'Singo Barong',
                'Macan Putih', 'Elang Jawa', 'Rajawali', 'Cakra Buana', 'Sangkuriang',
                'Mahadewa', 'Nusantara', 'Pusaka', 'Bintang Timur', 'Naga Sakti',
                'Jaguar', 'Phoenix', 'Cobra', 'Pegasus', 'Titan',
            ];

            $suffixes = [
                '', ' Junior', ' Solo', ' Sakti', ' Kencana',
                ' Mas', ' Muda', ' Putra', ' Raya', ' Agung',
                ' Pratama', ' Jaya', ' Mandala', ' Perkasa', ' Utama',
                ' Nusantara', ' Mataram', ' Surakarta', ' Sejati', ' Mutiara',
            ];

            $ringPrefix = [
                'Murai Batu' => 'BNR-SLO',
                'Cucak Ijo' => 'CI-SLO',
                'Kacer' => 'KC-JTG',
                'Lovebird' => 'LB-SLO',
                'Kenari' => 'KN-KLT',
                'Anis Merah' => 'AM-JTG',
                'Branjangan' => 'BJ-SLO',
            ];

            $catatanPool = [
                'Murai Batu' => 'Gaya tarung sujud agresif, tembakan cililin & kenari rapat.',
                'Cucak Ijo' => 'Ngentrok jambul istimewa, rol lagu tajam tanpa jeda.',
                'Kacer' => 'Buka ekor ngobra stabil, speed rapat tembakan gereja tarung.',
                'Lovebird' => 'Ngekek panjang konslet dari awal hingga akhir sesi.',
                'Kenari' => 'Cengkok meliuk mewah, volume kristal durasi 45 detik.',
                'Anis Merah' => 'Teler rebah mentok kiri kanan pules istimewa.',
                'Branjangan' => 'Hovering kepak sayap sembari bongkar isian.',
            ];

            $poolBySpecies = [
                'Murai Batu' => [],
                'Cucak Ijo' => [],
                'Kacer' => [],
                'Lovebird' => [],
                'Kenari' => [],
                'Anis Merah' => [],
                'Branjangan' => [],
            ];

            $birdCounter = 0;
            $makeUniqueBirdName = function (string $species) use (&$birdCounter, $baseNames, $suffixes) {
                $idx = $birdCounter++;
                $base = $baseNames[$idx % count($baseNames)];
                $suf = $suffixes[intdiv($idx, count($baseNames)) % count($suffixes)];
                return "{$base}{$suf}";
            };

            // Setiap peserta dapat: 3 Murai Batu, 3 Cucak Ijo, 3 Kacer, 2 Lovebird, 2 Kenari, 1 (Anis/Branjangan)
            $speciesPlan = [
                'Murai Batu', 'Murai Batu', 'Murai Batu',
                'Cucak Ijo', 'Cucak Ijo', 'Cucak Ijo',
                'Kacer', 'Kacer', 'Kacer',
                'Lovebird', 'Lovebird',
                'Kenari', 'Kenari',
            ];

            for ($i = 0; $i < 60; $i++) {
                $num = $i + 1;
                $peserta = User::create([
                    'kode_id' => sprintf('PST-%03d', $num),
                    'name' => $pesertaNames[$i],
                    'email' => sprintf('peserta%d@kicauscore.com', $num),
                    'phone' => sprintf('08130000%04d', $num),
                    'password' => $passwordHash,
                    'role' => 'peserta',
                ]);

                $typesForPeserta = array_merge($speciesPlan, [($i % 2 === 0) ? 'Anis Merah' : 'Branjangan']);

                foreach ($typesForPeserta as $bIdx => $jenis) {
                    $birdName = $makeUniqueBirdName($jenis);
                    $slug = Str::slug($birdName.'-'.$peserta->kode_id.'-'.$bIdx);

                    $burung = Burung::create([
                        'user_id' => $peserta->id,
                        'nama_burung' => $birdName,
                        'slug' => $slug,
                        'jenis_burung' => $jenis,
                        'no_ring' => $ringPrefix[$jenis].'-'.str_pad(($i * 15) + $bIdx + 101, 3, '0', STR_PAD_LEFT),
                        'catatan' => $catatanPool[$jenis],
                    ]);

                    // Sisakan 2 burung milik Peserta 1 (index 11 & 12) agar bisa demo Daftar Lomba secara live
                    if ($i === 0 && $bIdx >= 11 && $bIdx <= 12) {
                        continue;
                    }

                    $poolBySpecies[$jenis][] = [
                        'burung' => $burung,
                        'user' => $peserta,
                    ];
                }
            }

            // Helper: Daftarkan N burung dari N user BERBEDA & nama burung BERBEDA (diacak agar realistis)
            // Nilai juri kelipatan 0.5 dengan rata-rata bersih (.00 atau .50) dan peringkat acak antar gantangan
            $seedRegistrations = function (KategoriLomba $kat, string $jenis, int $count, array $assignedJuris, string $mode, bool $recycleFinished = false) use (&$poolBySpecies, $scoringService) {
                shuffle($poolBySpecies[$jenis]);

                $selected = [];
                $usedUsers = [];
                $usedNames = [];

                foreach ($poolBySpecies[$jenis] as $key => $item) {
                    $uid = $item['user']->id;
                    $bName = $item['burung']->nama_burung;

                    if (isset($usedUsers[$uid]) || isset($usedNames[$bName])) {
                        continue;
                    }

                    $selected[] = $item;
                    $usedUsers[$uid] = true;
                    $usedNames[$bName] = true;
                    unset($poolBySpecies[$jenis][$key]);

                    if (count($selected) >= $count) {
                        break;
                    }
                }
                $poolBySpecies[$jenis] = array_values($poolBySpecies[$jenis]);

                // Jika event sudah selesai (lampau), kembalikan separuh burung veteran ke pool agar bisa ikut lomba lagi di event hari ini
                if ($recycleFinished) {
                    foreach (array_slice($selected, 0, 20) as $veteran) {
                        $poolBySpecies[$jenis][] = $veteran;
                    }
                }

                // Acak urutan peringkat performa agar Juara 1 tidak selalu G-01 dan pemenang tiap kelas berbeda
                $perfRanks = range(0, max(0, count($selected) - 1));
                shuffle($perfRanks);

                $juriCount = count($assignedJuris);

                foreach ($selected as $idx => $item) {
                    $p = Pendaftaran::create([
                        'kategori_lomba_id' => $kat->id,
                        'burung_id' => $item['burung']->id,
                        'user_id' => $item['user']->id,
                        'nomor_gantangan' => $idx + 1,
                        'metode_pembayaran' => ($idx % 3 === 0) ? 'qris' : (($idx % 3 === 1) ? 'transfer' : 'cash'),
                        'status_pembayaran' => 'verified',
                        'bukti_pembayaran' => 'bukti_tiket_'.$kat->id.'_'.($idx + 1).'.jpg',
                    ]);

                    if ($mode === 'finished' || $mode === 'validasi' || $mode === 'ongoing') {
                        $statusVal = ($mode === 'ongoing') ? 'draft' : 'validated';

                        // Skor dasar acak realistis kelipatan 0.10 (mis. 90.5, 90.8, 90.7, 90.3)
                        $baseVis = rand(780, 975) / 10;
                        $baseAud = rand(800, 985) / 10;

                        // Offset seimbang kelipatan 0.10 agar tiap juri & rata-rata tetap bersih (.X0)
                        $balancedOffsets = match ($juriCount) {
                            3 => [0.0, 0.2, -0.2],
                            4 => [0.0, 0.2, -0.2, 0.0],
                            5 => [0.0, 0.2, -0.2, 0.1, -0.1],
                            default => array_fill(0, $juriCount, 0.0),
                        };

                        foreach ($assignedJuris as $jIdx => $juri) {
                            $offV = $balancedOffsets[$jIdx % count($balancedOffsets)];
                            $offA = $balancedOffsets[($jIdx + 1) % count($balancedOffsets)];

                            $v = max(75.0, min(99.5, $baseVis + $offV));
                            $a = max(75.0, min(99.5, $baseAud + $offA));

                            Penilaian::create([
                                'pendaftaran_id' => $p->id,
                                'juri_id' => $juri->id,
                                'skor_visual' => $v,
                                'skor_audio' => $a,
                                'total_skor_juri' => $v + $a,
                                'catatan' => $mode === 'ongoing' ? 'Penilaian live gantangan Solo Raya.' : 'Skor resmi tervalidasi.',
                                'status_validasi' => $statusVal,
                            ]);
                        }
                    }
                }

                if ($mode === 'finished' || $mode === 'validasi') {
                    $scoringService->validasiDanKunciKategori($kat->id, $mode);
                } elseif ($mode === 'ongoing') {
                    $scoringService->hitungHasilKategori($kat->id);
                }
            };

            // =====================================================================
            // 4. MASTER EVENTS (5 Events - Semua di Area Solo Raya)
            // =====================================================================

            // EVENT 1 (SELESAI - 3 Hari Lalu): Taman Balekambang, Surakarta
            $ev1 = Event::create([
                'nama_event' => 'Piala Raja Mangkunegaran 2026',
                'tanggal' => now()->subDays(3)->toDateString(),
                'jam_mulai' => '08:00',
                'jam_selesai' => '17:00',
                'lokasi' => 'Taman Balekambang, Surakarta',
                'deskripsi' => 'Kejuaraan Akbar Kicaumania Mangkunegaran Solo • Hasil Juara Tervalidasi & Terkunci.',
                'status' => 'finished',
            ]);

            $ev1K1 = KategoriLomba::create([
                'event_id' => $ev1->id, 'nama_kategori' => 'Murai Batu Ring Presiden', 'jenis_burung' => 'Murai Batu',
                'slug' => 'murai-batu-ring-presiden', 'biaya' => 500000, 'kuota' => 36, 'jam_mulai' => '08:30', 'jam_selesai' => '10:30', 'status_lomba' => 'finished',
            ]);
            $ev1K1->juris()->sync([$juris[0]->id, $juris[1]->id, $juris[2]->id, $juris[3]->id]);
            $seedRegistrations($ev1K1, 'Murai Batu', 36, [$juris[0], $juris[1], $juris[2], $juris[3]], 'finished', true);

            $ev1K2 = KategoriLomba::create([
                'event_id' => $ev1->id, 'nama_kategori' => 'Cucak Ijo Mangkunegaran', 'jenis_burung' => 'Cucak Ijo',
                'slug' => 'cucak-ijo-mangkunegaran', 'biaya' => 250000, 'kuota' => 36, 'jam_mulai' => '10:30', 'jam_selesai' => '12:30', 'status_lomba' => 'finished',
            ]);
            $ev1K2->juris()->sync([$juris[1]->id, $juris[3]->id, $juris[5]->id]);
            $seedRegistrations($ev1K2, 'Cucak Ijo', 36, [$juris[1], $juris[3], $juris[5]], 'finished', true);

            $ev1K3 = KategoriLomba::create([
                'event_id' => $ev1->id, 'nama_kategori' => 'Kacer Adipati', 'jenis_burung' => 'Kacer',
                'slug' => 'kacer-adipati', 'biaya' => 200000, 'kuota' => 36, 'jam_mulai' => '13:00', 'jam_selesai' => '15:00', 'status_lomba' => 'finished',
            ]);
            $ev1K3->juris()->sync([$juris[0]->id, $juris[2]->id, $juris[4]->id]);
            $seedRegistrations($ev1K3, 'Kacer', 36, [$juris[0], $juris[2], $juris[4]], 'finished', true);

            // EVENT 2 (HARI INI - FULL SLOT 36/36, DEMO JAM 13:00): Arena Alun-Alun Kidul, Surakarta
            $ev2 = Event::create([
                'nama_event' => 'Kicau Nusantara Cup 2026',
                'tanggal' => now()->toDateString(),
                'jam_mulai' => '08:30',
                'jam_selesai' => '17:30',
                'lokasi' => 'Arena Gantangan Alun-Alun Kidul, Surakarta',
                'deskripsi' => 'Kejuaraan Nasional Burung Berkicau Solo Raya • 2 Sesi Pagi Selesai, 1 Sesi Jam 13:00 Sedang Dinilai, 2 Sesi Sore Upcoming.',
                'status' => 'active',
            ]);

            $ev2K1 = KategoriLomba::create([
                'event_id' => $ev2->id, 'nama_kategori' => 'Murai Batu VIP 36G', 'jenis_burung' => 'Murai Batu',
                'slug' => 'murai-batu-vip-36g', 'biaya' => 350000, 'kuota' => 36, 'jam_mulai' => '08:30', 'jam_selesai' => '10:30', 'status_lomba' => 'finished',
            ]);
            $ev2K1->juris()->sync([$juris[0]->id, $juris[1]->id, $juris[2]->id]);
            $seedRegistrations($ev2K1, 'Murai Batu', 36, [$juris[0], $juris[1], $juris[2]], 'finished');

            $ev2K2 = KategoriLomba::create([
                'event_id' => $ev2->id, 'nama_kategori' => 'Cucak Ijo Super B', 'jenis_burung' => 'Cucak Ijo',
                'slug' => 'cucak-ijo-super-b', 'biaya' => 200000, 'kuota' => 36, 'jam_mulai' => '10:30', 'jam_selesai' => '12:30', 'status_lomba' => 'finished',
            ]);
            $ev2K2->juris()->sync([$juris[3]->id, $juris[4]->id, $juris[5]->id]);
            $seedRegistrations($ev2K2, 'Cucak Ijo', 36, [$juris[3], $juris[4], $juris[5]], 'finished');

            $ev2K3 = KategoriLomba::create([
                'event_id' => $ev2->id, 'nama_kategori' => 'Kacer Bintang', 'jenis_burung' => 'Kacer',
                'slug' => 'kacer-bintang', 'biaya' => 175000, 'kuota' => 36, 'jam_mulai' => '12:45', 'jam_selesai' => '14:30', 'status_lomba' => 'ongoing',
            ]);
            $ev2K3->juris()->sync([$juris[0]->id, $juris[1]->id, $juris[2]->id]);
            $seedRegistrations($ev2K3, 'Kacer', 36, [$juris[0], $juris[1], $juris[2]], 'ongoing');

            $ev2K4 = KategoriLomba::create([
                'event_id' => $ev2->id, 'nama_kategori' => 'Lovebird Champion A', 'jenis_burung' => 'Lovebird',
                'slug' => 'lovebird-champion-a', 'biaya' => 150000, 'kuota' => 36, 'jam_mulai' => '15:00', 'jam_selesai' => '16:30', 'status_lomba' => 'upcoming',
            ]);
            $ev2K4->juris()->sync([$juris[6]->id, $juris[7]->id, $juris[8]->id]);
            $seedRegistrations($ev2K4, 'Lovebird', 36, [$juris[6], $juris[7], $juris[8]], 'upcoming');

            $ev2K5 = KategoriLomba::create([
                'event_id' => $ev2->id, 'nama_kategori' => 'Kenari Reguler', 'jenis_burung' => 'Kenari',
                'slug' => 'kenari-reguler', 'biaya' => 100000, 'kuota' => 36, 'jam_mulai' => '16:30', 'jam_selesai' => '17:30', 'status_lomba' => 'upcoming',
            ]);
            $ev2K5->juris()->sync([$juris[7]->id, $juris[8]->id, $juris[9]->id]);
            $seedRegistrations($ev2K5, 'Kenari', 36, [$juris[7], $juris[8], $juris[9]], 'upcoming');

            // EVENT 3 (FRESH EVENT HARI INI - FULL SLOT 36/36, DEMO JAM 13:00): Gantangan Sriwedari, Surakarta
            $ev3 = Event::create([
                'nama_event' => 'Festival Kicau Solo Raya 2026',
                'tanggal' => now()->toDateString(),
                'jam_mulai' => '08:30',
                'jam_selesai' => '17:00',
                'lokasi' => 'Gantangan Sriwedari Arena, Surakarta',
                'deskripsi' => 'Festival Bergengsi Kicaumania Solo Raya • Full Slot 36/36 di Semua Kelas.',
                'status' => 'active',
            ]);

            $ev3K1 = KategoriLomba::create([
                'event_id' => $ev3->id, 'nama_kategori' => 'Murai Batu Eksklusif 36G', 'jenis_burung' => 'Murai Batu',
                'slug' => 'murai-batu-eksklusif-36g', 'biaya' => 400000, 'kuota' => 36, 'jam_mulai' => '08:30', 'jam_selesai' => '10:30', 'status_lomba' => 'finished',
            ]);
            $ev3K1->juris()->sync([$juris[0]->id, $juris[1]->id, $juris[2]->id]);
            $seedRegistrations($ev3K1, 'Murai Batu', 36, [$juris[0], $juris[1], $juris[2]], 'finished');

            $ev3K2 = KategoriLomba::create([
                'event_id' => $ev3->id, 'nama_kategori' => 'Cucak Ijo Festival', 'jenis_burung' => 'Cucak Ijo',
                'slug' => 'cucak-ijo-festival', 'biaya' => 200000, 'kuota' => 36, 'jam_mulai' => '10:30', 'jam_selesai' => '12:30', 'status_lomba' => 'finished',
            ]);
            $ev3K2->juris()->sync([$juris[3]->id, $juris[4]->id, $juris[5]->id]);
            $seedRegistrations($ev3K2, 'Cucak Ijo', 36, [$juris[3], $juris[4], $juris[5]], 'finished');

            $ev3K3 = KategoriLomba::create([
                'event_id' => $ev3->id, 'nama_kategori' => 'Kacer Solo Raya', 'jenis_burung' => 'Kacer',
                'slug' => 'kacer-solo-raya', 'biaya' => 175000, 'kuota' => 36, 'jam_mulai' => '12:45', 'jam_selesai' => '14:30', 'status_lomba' => 'ongoing',
            ]);
            $ev3K3->juris()->sync([$juris[0]->id, $juris[3]->id, $juris[4]->id]);
            $seedRegistrations($ev3K3, 'Kacer', 36, [$juris[0], $juris[3], $juris[4]], 'ongoing');

            $ev3K4 = KategoriLomba::create([
                'event_id' => $ev3->id, 'nama_kategori' => 'Kenari Bebas Aksi', 'jenis_burung' => 'Kenari',
                'slug' => 'kenari-bebas-aksi', 'biaya' => 125000, 'kuota' => 36, 'jam_mulai' => '15:00', 'jam_selesai' => '17:00', 'status_lomba' => 'upcoming',
            ]);
            $ev3K4->juris()->sync([$juris[8]->id, $juris[9]->id]);
            $seedRegistrations($ev3K4, 'Kenari', 36, [$juris[8], $juris[9]], 'upcoming');

            // EVENT 4 (UPCOMING +7 HARI): Stadion Manahan Open Arena, Solo
            $ev4 = Event::create([
                'nama_event' => 'Piala Presiden Kicaumania 2026',
                'tanggal' => now()->addDays(7)->toDateString(),
                'jam_mulai' => '08:00',
                'jam_selesai' => '17:00',
                'lokasi' => 'Stadion Manahan Open Arena, Solo',
                'deskripsi' => 'Turnamen Akbar Bergengsi Se-Solo Raya & Jawa Tengah • Pendaftaran Early-Bird Dibuka.',
                'status' => 'active',
            ]);

            $ev4K1 = KategoriLomba::create([
                'event_id' => $ev4->id, 'nama_kategori' => 'Murai Batu Presiden Super', 'jenis_burung' => 'Murai Batu',
                'slug' => 'murai-batu-presiden-super', 'biaya' => 500000, 'kuota' => 36, 'jam_mulai' => '09:00', 'jam_selesai' => '11:00', 'status_lomba' => 'upcoming',
            ]);
            $ev4K1->juris()->sync([$juris[0]->id, $juris[1]->id, $juris[2]->id, $juris[3]->id]);
            $seedRegistrations($ev4K1, 'Murai Batu', 5, [$juris[0], $juris[1], $juris[2], $juris[3]], 'upcoming');

            // Tambah 3 pendaftaran status PENDING dari user berbeda untuk demo antrian verifikasi Admin
            $pendingCount = 0;
            $existingUsersInEv4K1 = Pendaftaran::where('kategori_lomba_id', $ev4K1->id)->pluck('user_id')->all();
            foreach ($poolBySpecies['Murai Batu'] as $key => $bItem) {
                if (in_array($bItem['user']->id, $existingUsersInEv4K1)) {
                    continue;
                }
                Pendaftaran::create([
                    'kategori_lomba_id' => $ev4K1->id,
                    'burung_id' => $bItem['burung']->id,
                    'user_id' => $bItem['user']->id,
                    'metode_pembayaran' => 'transfer',
                    'status_pembayaran' => 'pending',
                    'bukti_pembayaran' => 'bukti_transfer_presiden_'.($pendingCount + 1).'.jpg',
                ]);
                $existingUsersInEv4K1[] = $bItem['user']->id;
                unset($poolBySpecies['Murai Batu'][$key]);
                $pendingCount++;
                if ($pendingCount >= 3) {
                    break;
                }
            }
            $poolBySpecies['Murai Batu'] = array_values($poolBySpecies['Murai Batu']);

            $ev4K2 = KategoriLomba::create([
                'event_id' => $ev4->id, 'nama_kategori' => 'Cucak Ijo Manahan', 'jenis_burung' => 'Cucak Ijo',
                'slug' => 'cucak-ijo-manahan', 'biaya' => 250000, 'kuota' => 36, 'jam_mulai' => '11:00', 'jam_selesai' => '12:30', 'status_lomba' => 'upcoming',
            ]);
            $ev4K2->juris()->sync([$juris[4]->id, $juris[5]->id]);
            $seedRegistrations($ev4K2, 'Cucak Ijo', 4, [$juris[4], $juris[5]], 'upcoming');

            $ev4K3 = KategoriLomba::create([
                'event_id' => $ev4->id, 'nama_kategori' => 'Kacer Mataram', 'jenis_burung' => 'Kacer',
                'slug' => 'kacer-mataram', 'biaya' => 200000, 'kuota' => 36, 'jam_mulai' => '13:30', 'jam_selesai' => '15:00', 'status_lomba' => 'upcoming',
            ]);
            $ev4K3->juris()->sync([$juris[6]->id, $juris[7]->id]);
            $seedRegistrations($ev4K3, 'Kacer', 5, [$juris[6], $juris[7]], 'upcoming');

            $ev4K4 = KategoriLomba::create([
                'event_id' => $ev4->id, 'nama_kategori' => 'Lovebird Konslet Mania', 'jenis_burung' => 'Lovebird',
                'slug' => 'lovebird-konslet-mania', 'biaya' => 150000, 'kuota' => 36, 'jam_mulai' => '15:00', 'jam_selesai' => '16:30', 'status_lomba' => 'upcoming',
            ]);
            $ev4K4->juris()->sync([$juris[8]->id, $juris[9]->id]);
            $seedRegistrations($ev4K4, 'Lovebird', 4, [$juris[8], $juris[9]], 'upcoming');

            // EVENT 5 (UPCOMING +14 HARI): De Tjolomadoe Arena, Karanganyar (Solo Raya)
            $ev5 = Event::create([
                'nama_event' => 'Grand Prix Solo Raya Master 2026',
                'tanggal' => now()->addDays(14)->toDateString(),
                'jam_mulai' => '08:00',
                'jam_selesai' => '17:30',
                'lokasi' => 'De Tjolomadoe Arena, Karanganyar (Solo Raya)',
                'deskripsi' => 'Seri Grand Prix Solo Raya Master 2026 • Perebutan Piala Bergilir & Tiket Pendaftaran Online Dibuka.',
                'status' => 'active',
            ]);

            $ev5K1 = KategoriLomba::create([
                'event_id' => $ev5->id, 'nama_kategori' => 'Murai Batu Master Solo Raya', 'jenis_burung' => 'Murai Batu',
                'slug' => 'murai-batu-master-solo-raya', 'biaya' => 750000, 'kuota' => 36, 'jam_mulai' => '09:00', 'jam_selesai' => '11:30', 'status_lomba' => 'upcoming',
            ]);
            $ev5K1->juris()->sync([$juris[0]->id, $juris[1]->id, $juris[2]->id, $juris[3]->id, $juris[4]->id]);
            $seedRegistrations($ev5K1, 'Murai Batu', 5, [$juris[0], $juris[1], $juris[2], $juris[3], $juris[4]], 'upcoming');

            $ev5K2 = KategoriLomba::create([
                'event_id' => $ev5->id, 'nama_kategori' => 'Cucak Ijo Karanganyar', 'jenis_burung' => 'Cucak Ijo',
                'slug' => 'cucak-ijo-karanganyar', 'biaya' => 350000, 'kuota' => 36, 'jam_mulai' => '11:30', 'jam_selesai' => '13:00', 'status_lomba' => 'upcoming',
            ]);
            $ev5K2->juris()->sync([$juris[5]->id, $juris[6]->id]);
            $seedRegistrations($ev5K2, 'Cucak Ijo', 4, [$juris[5], $juris[6]], 'upcoming');

            $ev5K3 = KategoriLomba::create([
                'event_id' => $ev5->id, 'nama_kategori' => 'Kacer Hitam Putih', 'jenis_burung' => 'Kacer',
                'slug' => 'kacer-hitam-putih', 'biaya' => 250000, 'kuota' => 36, 'jam_mulai' => '13:30', 'jam_selesai' => '15:00', 'status_lomba' => 'upcoming',
            ]);
            $ev5K3->juris()->sync([$juris[7]->id, $juris[8]->id]);
            $seedRegistrations($ev5K3, 'Kacer', 5, [$juris[7], $juris[8]], 'upcoming');

            $ev5K4 = KategoriLomba::create([
                'event_id' => $ev5->id, 'nama_kategori' => 'Anis Merah Teler Mania', 'jenis_burung' => 'Anis Merah',
                'slug' => 'anis-merah-teler-mania', 'biaya' => 200000, 'kuota' => 36, 'jam_mulai' => '15:00', 'jam_selesai' => '16:30', 'status_lomba' => 'upcoming',
            ]);
            $ev5K4->juris()->sync([$juris[1]->id, $juris[9]->id]);
            $seedRegistrations($ev5K4, 'Anis Merah', 4, [$juris[1], $juris[9]], 'upcoming');

            $ev5K5 = KategoriLomba::create([
                'event_id' => $ev5->id, 'nama_kategori' => 'Branjangan Java Ring', 'jenis_burung' => 'Branjangan',
                'slug' => 'branjangan-java-ring', 'biaya' => 200000, 'kuota' => 36, 'jam_mulai' => '16:30', 'jam_selesai' => '17:30', 'status_lomba' => 'upcoming',
            ]);
            $ev5K5->juris()->sync([$juris[3]->id, $juris[8]->id]);
            $seedRegistrations($ev5K5, 'Branjangan', 4, [$juris[3], $juris[8]], 'upcoming');
        });
    }
}
