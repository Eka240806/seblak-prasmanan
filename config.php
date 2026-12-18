<?php

class Database
{
    private $db;
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "seblak_prasmanan";
    private $port = "3306";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host={$this->servername};port={$this->port};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->db->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->db->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

            $this->db->setAttribute(
                PDO::ATTR_EMULATE_PREPARES,
                false
            );

        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    // Validasi nama tabel dan kolom
    private function validName($name)
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new Exception("Nama tabel atau kolom tidak valid.");
        }

        return "`" . $name . "`";
    }

    // Membuat kondisi WHERE
    private function buildWhere($where, &$values)
    {
        if (empty($where)) {
            throw new Exception("Kondisi WHERE tidak boleh kosong.");
        }

        $conditions = [];

        foreach ($where as $key => $value) {
            $column = $this->validName($key);

            if ($value === null) {
                $conditions[] = $column . " IS NULL";
            } else {
                $conditions[] = $column . " = ?";
                $values[] = $value;
            }
        }

        return implode(" AND ", $conditions);
    }

    // Menampilkan seluruh data
    public function show($tabel)
    {
        $table = $this->validName($tabel);

        $query = $this->db->prepare(
            "SELECT * FROM $table"
        );

        $query->execute();

        return $query->fetchAll();
    }

    // Mengambil banyak data berdasarkan kondisi
    public function getWhere($tabel, $where)
    {
        $table = $this->validName($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $sql = "SELECT * FROM $table WHERE $condition";

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->fetchAll();
    }

    // Mengambil satu data
    public function get($tabel, $where)
    {
        $table = $this->validName($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $sql = "SELECT * FROM $table WHERE $condition LIMIT 1";

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->fetch();
    }

    // Menghitung jumlah data
    public function countWhere($tabel, $where)
    {
        $table = $this->validName($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $sql = "SELECT COUNT(*) FROM $table WHERE $condition";

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return (int) $query->fetchColumn();
    }

    // Menghapus data
    public function del($tabel, $where)
    {
        $table = $this->validName($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $sql = "DELETE FROM $table WHERE $condition";

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->rowCount();
    }

    // Menambahkan data
    public function insert($table, $data = [])
    {
        try {
            if (empty($data)) {
                return 0;
            }

            $table = $this->validName($table);

            $columns = array_map(
                [$this, 'validName'],
                array_keys($data)
            );

            $placeholders = implode(
                ', ',
                array_fill(0, count($data), '?')
            );

            $sql = "INSERT INTO $table (" .
                implode(', ', $columns) .
                ") VALUES ($placeholders)";

            $query = $this->db->prepare($sql);

            $query->execute(array_values($data));

            return 1;

        } catch (PDOException $e) {
            return 0;
        }
    }

    // Memperbarui data
    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            if (empty($setvals) || empty($condition)) {
                return 0;
            }

            $table = $this->validName($tabel);

            $set = [];
            $values = [];

            foreach ($setvals as $key => $value) {
                $set[] = $this->validName($key) . " = ?";
                $values[] = $value;
            }

            $whereValues = [];

            $where = $this->buildWhere(
                $condition,
                $whereValues
            );

            $sql = "UPDATE $table SET " .
                implode(', ', $set) .
                " WHERE $where";

            $query = $this->db->prepare($sql);

            $query->execute(
                array_merge($values, $whereValues)
            );

            return 1;

        } catch (PDOException $e) {
            return 0;
        }
    }

    // Mengambil ID data yang baru saja ditambahkan (dipakai untuk pesanan)
    public function lastId()
    {
        return (int) $this->db->lastInsertId();
    }

    // Transaksi: semua data pesanan disimpan bersama-sama atau dibatalkan semua
    public function mulai()
    {
        $this->db->beginTransaction();
    }

    public function selesai()
    {
        $this->db->commit();
    }

    public function batal()
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    // Menjalankan query SQL
    public function sql($sql, $params = [])
    {
        $query = $this->db->prepare($sql);

        $query->execute($params);

        return $query->fetchAll();
    }
}

// ===== Fungsi bantu (tambahan untuk Seblak Prasmanan) =====

// Menulis angka sebagai rupiah, contoh: Rp 14.000
function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// Mengamankan teks sebelum ditampilkan di halaman
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Label status pesanan
function labelStatus($status)
{
    $label = [
        'diterima'   => 'Diterima',
        'dimasak'    => 'Sedang dimasak',
        'siap'       => 'Siap diambil/diantar',
        'selesai'    => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];

    return $label[$status] ?? $status;
}

// Badge berwarna untuk status pesanan
function badgeStatus($status)
{
    $warna = [
        'diterima'   => 'secondary',
        'dimasak'    => 'warning',
        'siap'       => 'primary',
        'selesai'    => 'success',
        'dibatalkan' => 'danger'
    ];

    return '<span class="badge text-bg-' . ($warna[$status] ?? 'secondary') . '">'
        . e(labelStatus($status)) . '</span>';
}

// Badge status pembayaran
function badgeBayar($status)
{
    if ($status === 'lunas') {
        return '<span class="badge text-bg-success">Lunas</span>';
    }

    return '<span class="badge text-bg-danger">Belum bayar</span>';
}

// Nama metode pembayaran
function labelBayar($metode)
{
    $label = [
        'transfer' => 'Transfer Bank',
        'cod'      => 'Bayar di Tempat',
        'qris'     => 'QRIS'
    ];

    return $label[$metode] ?? $metode;
}

// Badge status pembayaran sebuah pesanan.
// Transfer yang sudah ada buktinya tetapi belum dikonfirmasi admin = "Menunggu verifikasi".
function badgeBayarPesanan($o)
{
    if ($o['status_bayar'] === 'lunas') {
        return badgeBayar('lunas');
    }

    if ($o['metode_bayar'] === 'transfer' && !empty($o['bukti_bayar'])) {
        return '<span class="badge text-bg-warning">Menunggu verifikasi</span>';
    }

    return badgeBayar('belum_bayar');
}

?>
