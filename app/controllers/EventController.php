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
        return $this->eventModel->getActiveEvent();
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
        if (!isset($_SESSION['user'])) {
            header('Location: ?page=login');
            exit;
        }

        if ($_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            header('Location: ./');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_event_baru'])) {
            unset($_SESSION['edit_event_id']);

            header('Location: ?page=admin/event#form-event');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batal_edit_event'])) {
            unset($_SESSION['edit_event_id']);

            header('Location: ?page=admin/event#form-event');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pilih_edit_event'])) {
            $idEvent = filter_var($_POST['id_event'] ?? null, FILTER_VALIDATE_INT);

            if (!$idEvent) {
                header('Location: ?page=admin/event');
                exit;
            }

            $event = $this->eventModel->getEventForEdit(
                $idEvent,
                $_SESSION['user']['id_ukm']
            );

            if (!$event) {
                $_SESSION['addEvent'] = [
                    'success' => false,
                    'message' => 'Event tidak ditemukan atau bukan milik UKM Anda.'
                ];

                header('Location: ?page=admin/event');
                exit;
            }

            $_SESSION['edit_event_id'] = $idEvent;

            header('Location: ?page=admin/event#form-event');
            exit;
        }

        $editEvent = null;

        if (isset($_SESSION['edit_event_id'])) {
            $editEvent = $this->eventModel->getEventForEdit(
                $_SESSION['edit_event_id'],
                $_SESSION['user']['id_ukm']
            );

            if (!$editEvent) {
                unset($_SESSION['edit_event_id']);
            }
        }
        $daftarEvent = [];
        $events = $this->eventModel->getEventByIdUkm($_SESSION['user']['id_ukm']);
        foreach ($events as $e) {
            $status = strtotime($e['tanggal_selesai']) >= time() ? 'Aktif' : 'Selesai';
            $peserta = $this->tiketModel->countJumlahPendaftar($e['id_event']);
            $daftarEvent[] = [
                'id_event' => $e['id_event'],
                'nama' => $e['nama_event'],
                'tanggal' => $e['tanggal_mulai'],
                'lokasi' => $e['lokasi'],
                'peserta' => $peserta . '/' . $e['kuota'],
                'status' => $status,
                'kategori' => $e['nama_kategori'],
                'deskripsi' => $e['deskripsi'],
                'tanggal_mulai' => $e['tanggal_mulai'],
                'tanggal_selesai' => $e['tanggal_selesai'],
                'kuota' => $e['kuota'],
                'harga' => $e['harga']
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

    public function updateEvent(array $data)
    {
        $idEvent = filter_var($data['id_event'] ?? null, FILTER_VALIDATE_INT);

        if (
            !$idEvent || !isset($_SESSION['edit_event_id']) ||
            $idEvent != $_SESSION['edit_event_id']
        ) {
            header('Location: ?page=admin/event');
            exit;
        }

        $eventLama = $this->eventModel->getEventForEdit(
            $idEvent,
            $_SESSION['user']['id_ukm']
        );

        if (!$eventLama) {
            unset($_SESSION['edit_event_id']);
            header('Location: ?page=admin/event');
            exit;
        }

        try {
            $poster = $eventLama['poster'];

            if (
                isset($_FILES['poster']) &&
                $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $poster = $this->storageModel->upload($_FILES['poster'], 'events');
            }

            $result = $this->eventModel->update(
                $idEvent,
                $_SESSION['user']['id_ukm'],
                $data['id_kategori'],
                $data['nama_event'],
                $data['deskripsi'],
                $data['tanggal_mulai'] . ' ' . $data['jam_mulai'],
                $data['tanggal_selesai'] . ' ' . $data['jam_selesai'],
                $data['lokasi'],
                $data['kuota'],
                $poster
            );

            if ($result['success']) {
                if ($poster !== $eventLama['poster']) {
                    $this->storageModel->delete($eventLama['poster']);
                }

                unset($_SESSION['edit_event_id']);
            }

            $_SESSION['addEvent'] = $result;
        } catch (Exception $e) {
            $_SESSION['addEvent'] = [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }

        header('Location: ?page=admin/event');
        exit;
    }

    public function hapusEvent(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?page=admin/event');
            exit;
        }

        $id_event = (int) ($_POST['id_event'] ?? 0);
        $id_ukm = (int) ($_SESSION['user']['id_ukm'] ?? 0);

        if ($id_event <= 0 || $id_ukm <= 0) {
            header('Location: ?page=admin/event');
            exit;
        }

        $berhasil = $this->eventModel->softDelete($id_event, $id_ukm);

        if (!$berhasil) {
            $_SESSION['hapusMessage'] = 'Event ini masih aktif dan memiliki pendaftar';
        } else {
            $_SESSION['hapusMessage'] = 'Event berhasil dihapus.';
        }

        header('Location: ?page=admin/event');
        exit;
    }
}
