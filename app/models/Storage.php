
<?php

require_once __DIR__ . '/../../includes/env.php';

class Storage
{
    private $supabaseUrl;
    private $apiKey;
    private $bucket;

    public function __construct()
    {
        $this->supabaseUrl = $_ENV['SUPABASE_URL'];
        $this->apiKey = $_ENV['SUPABASE_SERVICE_ROLE_KEY'];
        $this->bucket = $_ENV['SUPABASE_BUCKET'];
    }

    public function upload($file, $folder)
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload gambar gagal.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Ukuran gambar maksimal 5 MB.');
        }

        $mime = mime_content_type($file['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime])) {
            throw new Exception('Format gambar tidak didukung.');
        }

        $filename = $folder . '/' . uniqid() . '.' . $allowed[$mime];

        $url = $this->supabaseUrl . '/storage/v1/object/'
            . $this->bucket . '/' . $filename;

        $content = file_get_contents($file['tmp_name']);

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $content,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->apiKey,
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: ' . $mime
            ]
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false || ($status !== 200 && $status !== 201)) {
            throw new Exception('Gagal menyimpan gambar: ' . $response);
        }

        return $filename;
    }

    public function delete(string $path): bool
    {
        $url = $this->supabaseUrl . '/storage/v1/object/'
            . $this->bucket . '/' . $path;

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->apiKey,
                'Authorization: Bearer ' . $this->apiKey
            ]
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return $response !== false && $status >= 200 && $status < 300;
    }

    /**
     * URL publik gambar di Supabase Storage.
     *
     * $lebar diisi untuk gambar yang tampil kecil (kartu event, logo). Supabase
     * lalu mengirim versi yang sudah diperkecil (WebP), bukan file asli 475 KB.
     * Tanpa $lebar, URL lama tetap dipakai (mis. bukti pembayaran yang harus
     * dibaca petugas dalam ukuran penuh).
     */
    public function getImage(string $path, ?int $lebar = null)
    {
        // Poster dari sumber eksternal (mis. stok foto) sudah berupa URL utuh.
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if ($lebar !== null && $lebar > 0) {
            return $this->supabaseUrl . '/storage/v1/render/image/public/'
                . $this->bucket . '/' . $path
                . '?width=' . $lebar . '&quality=75&format=webp';
        }

        return $this->supabaseUrl . '/storage/v1/object/public/'
            . $this->bucket . '/' . $path;
    }
}
