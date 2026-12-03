<?php

require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Storage.php';
require_once __DIR__ . '/../models/Tiket.php';
class EventController
{
    private Event $eventModel;
    private Category $categoryModel;
    private Storage $storageModel;
    private Tiket $tiketModel;

    public function __construct(PDO $pdo)
    {
        $this->eventModel = new Event($pdo);
        $this->categoryModel = new Category($pdo);
        $this->storageModel = new Storage();
        $this->tiketModel = new Tiket($pdo);
    }

    public function index(): array
    {
        return $this->eventModel->getAll();
    }

    public function getCategory(): array
    {
        return $this->categoryModel->getAll();
    }

    public function getDetailEvent(int $id_event): array
    {
        $result = $this->eventModel->getEventById($id_event);
        $result['kuota_terkonfirmasi'] = $this->tiketModel->countJumlahPendaftar($id_event);
        return $result;
    }

    public function getEventByUkmID(int $idUkm)
    {
        return $this->eventModel->getEventByIdUkm($idUkm);
    }

    public function addEvent(array $data)
    {

        $poster = $this->storageModel->upload($_FILES['poster'], 'events');
        $result = $this->eventModel->insert(
            $_SESSION['user']['id_admin_ukm'],
            $data['id_kategori'],
            $data['nama_event'],
            $data['deskripsi'],
            $data['tanggal_mulai'] . ' ' . $data['jam_mulai'],
            $data['tanggal_selesai'] . ' ' . $data['jam_selesai'],
            $data['lokasi'],
            $data['kuota'],
            $data['harga'],
            $poster
        );
        $_SESSION['addEvent'] = $result;
        if ($result['success'] == true) {
            header('Location: ?page=admin/event');
            exit;
        } else {
            header('Location: ?page=admin/event#form-event');
            exit;
        }
    }

    public function fetchHalamanEventAdmin()
    {
        $daftarEvent = [
            // ['nama' => 'Simposium Nasional AI 2026',    'tanggal' => '25 April 2026', 'lokasi' => 'Gedung Rektorat',     'peserta' => '120/150', 'status' => 'Aktif',   'kategori' => 'Seminar'],
            // ['nama' => 'Workshop No-Code App Maker',    'tanggal' => '28 April 2026', 'lokasi' => 'Lab Multimedia D',    'peserta' => '35/50',   'status' => 'Aktif',   'kategori' => 'Workshop'],
            // ['nama' => 'Webinar Kewirausahaan Startup', 'tanggal' => '02 Mei 2026',   'lokasi' => 'Online Zoom Meeting', 'peserta' => '250/300', 'status' => 'Draft',   'kategori' => 'Webinar'],
            // ['nama' => 'Kompetisi UI/UX Nasional',      'tanggal' => '15 Mei 2026',   'lokasi' => 'Gedung Teater Utama', 'peserta' => '80/100',  'status' => 'Aktif',   'kategori' => 'Kompetisi'],
            // ['nama' => 'Coding Camp Mahasiswa 2026',    'tanggal' => '01 Juni 2026',  'lokasi' => 'Aula Gedung C',       'peserta' => '12/40',   'status' => 'Draft',   'kategori' => 'Workshop'],
            // ['nama' => 'Pelepasan Alumni & Job Fair',   'tanggal' => '10 Juni 2026',  'lokasi' => 'Plaza Kampus Utama',  'peserta' => '500/500', 'status' => 'Selesai', 'kategori' => 'Seminar'],
        ];

        $events = $this->eventModel->getEventByIdUkm($_SESSION['user']['id_ukm']);
        foreach ($events as $e) {
            $status=strtotime($e['tanggal_selesai'])>=time()?'Aktif':'Selesai';
            $peserta=$this->tiketModel->countJumlahPendaftar($e['id_event']);
            $daftarEvent[]=[
                'nama'=>$e['nama_event'],
                'tanggal'=>$e['tanggal_mulai'],
                'lokasi'=>$e['lokasi'],
                'peserta'=> $peserta.'/'.$e['kuota'],
                'status'=>$status,
                'kategori'=>$e['nama_kategori']
            ];
        }
        if (!isset($_SESSION['user'])) {
            header('Location: ?page=login');
            exit;
        }

        if ($_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            header('Location: ./');
            exit;
        }
        $categories = $this->categoryModel->getAll();
        // var_dump($category);
        require __DIR__ . '/../views/admin/event.php';
    }
}
