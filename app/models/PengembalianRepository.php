<?php

/**
 * PengembalianRepository: pencatatan pengembalian unit beserta kondisinya, riwayat, dan rekap.
 * Pengembalian boleh dilakukan sebagian: satu peminjaman dapat memiliki beberapa catatan pengembalian.
 */
class PengembalianRepository
{
    private PDO $db;

    // Constructor: ambil koneksi PDO dari Database (Singleton)
    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Unit dalam satu peminjaman + info apakah sudah dikembalikan
    public function unitStatus(int $idPeminjaman): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.id_detail, un.id_unit, un.kode_unit, un.nomor_seri, un.lokasi_penyimpanan,
                    a.nama_alat, dp.id_detail_pengembalian, dp.kondisi_saat_kembali, dp.catatan AS catatan_kembali,
                    pg.tanggal_pengembalian
             FROM detail_peminjaman d
             JOIN unit_alat un ON un.id_unit = d.id_unit
             JOIN alat a ON a.id_alat = un.id_alat
             LEFT JOIN detail_pengembalian dp ON dp.id_detail = d.id_detail
             LEFT JOIN pengembalian pg ON pg.id_pengembalian = dp.id_pengembalian
             WHERE d.id_peminjaman = ?
             ORDER BY un.kode_unit'
        );
        $stmt->execute([$idPeminjaman]);
        return $stmt->fetchAll();
    }

    // Daftar pengembalian untuk satu peminjaman (riwayat)
    public function riwayat(int $idPeminjaman): array
    {
        $stmt = $this->db->prepare(
            'SELECT pg.id_pengembalian, pg.tanggal_pengembalian, pg.catatan, ad.nama AS nama_admin
             FROM pengembalian pg
             JOIN users ad ON ad.id_user = pg.id_admin
             WHERE pg.id_peminjaman = ?
             ORDER BY pg.tanggal_pengembalian DESC, pg.id_pengembalian DESC'
        );
        $stmt->execute([$idPeminjaman]);
        return $stmt->fetchAll();
    }

    /**
     * Proses pengembalian dalam satu transaksi.
     * $items = [ id_detail => ['kondisi' => 'baik|rusak|perlu_perbaikan', 'catatan' => '...'], ... ]
     */
    public function proses(int $idPeminjaman, int $idAdmin, ?string $catatan, array $items): int
    {
        if (!$items) {
            throw new RuntimeException('Pilih minimal satu unit yang dikembalikan.');
        }

        $this->db->beginTransaction();

        try {
            // Kunci peminjaman, pastikan statusnya boleh diproses
            $p = $this->db->prepare('SELECT status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
            $p->execute([$idPeminjaman]);
            $status = $p->fetchColumn();

            if (!in_array($status, ['disetujui', 'berlangsung'], true)) {
                throw new RuntimeException('Peminjaman ini tidak dalam status yang bisa dikembalikan.');
            }

            // Ambil detail yang belum dikembalikan (dikunci)
            $d = $this->db->prepare(
                'SELECT d.id_detail, d.id_unit
                 FROM detail_peminjaman d
                 LEFT JOIN detail_pengembalian dp ON dp.id_detail = d.id_detail
                 WHERE d.id_peminjaman = ? AND dp.id_detail IS NULL
                 FOR UPDATE'
            );
            $d->execute([$idPeminjaman]);
            $belum = [];
            foreach ($d->fetchAll() as $row) {
                $belum[(int)$row['id_detail']] = (int)$row['id_unit'];
            }

            // Semua id_detail yang dikirim harus termasuk yang belum dikembalikan
            foreach (array_keys($items) as $idDetail) {
                if (!isset($belum[$idDetail])) {
                    throw new RuntimeException('Ada unit yang tidak valid atau sudah dikembalikan.');
                }
            }

            $insPg = $this->db->prepare(
                'INSERT INTO pengembalian (id_peminjaman, id_admin, catatan) VALUES (?, ?, ?)'
            );
            $insPg->execute([$idPeminjaman, $idAdmin, $catatan]);
            $idPengembalian = (int)$this->db->lastInsertId();

            $insDet = $this->db->prepare(
                'INSERT INTO detail_pengembalian (id_pengembalian, id_detail, kondisi_saat_kembali, catatan)
                 VALUES (?, ?, ?, ?)'
            );
            $upUnit = $this->db->prepare(
                'UPDATE unit_alat SET kondisi = ?, status_unit = ? WHERE id_unit = ?'
            );

            foreach ($items as $idDetail => $item) {
                $kondisi = $item['kondisi'];
                $insDet->execute([$idPengembalian, $idDetail, $kondisi, $item['catatan']]);

                $statusUnit = $kondisi === 'baik' ? 'tersedia' : 'tidak_tersedia';
                $upUnit->execute([$kondisi, $statusUnit, $belum[$idDetail]]);
            }

            // Status peminjaman: selesai kalau semua unit sudah kembali, selain itu berlangsung
            $sisa = count($belum) - count($items);
            $statusBaru = $sisa === 0 ? 'selesai' : 'berlangsung';
            $upP = $this->db->prepare('UPDATE peminjaman SET status = ? WHERE id_peminjaman = ?');
            $upP->execute([$statusBaru, $idPeminjaman]);

            $this->db->commit();
            return $idPengembalian;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }


    // FROM + JOIN yang dipakai bersama oleh daftar riwayat dan rekap,
    // supaya tabel, angka rekap, dan PDF selalu memakai himpunan data yang sama.
    private const DARI_RIWAYAT = 'FROM pengembalian pg
                JOIN users ad ON ad.id_user = pg.id_admin
                JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
                JOIN users pm ON pm.id_user = p.id_user
                JOIN detail_pengembalian dp ON dp.id_pengembalian = pg.id_pengembalian
                JOIN detail_peminjaman d ON d.id_detail = dp.id_detail
                JOIN unit_alat un ON un.id_unit = d.id_unit';

    /**
     * Susun WHERE dari pencarian dan periode.
     * $dari / $sampai berformat Y-m-d (sudah divalidasi pemanggil) atau null.
     * Periode memakai kolom pengembalian.tanggal_pengembalian (waktu pengembalian yang tersimpan),
     * dan tanggal akhir dihitung sampai akhir hari tersebut (< hari berikutnya 00:00:00).
     * Return [string $where, array $params].
     */
    private function filter(string $q, ?string $dari, ?string $sampai): array
    {
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(pm.nama LIKE ? OR pm.username LIKE ? OR un.kode_unit LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }

        if ($dari !== null) {
            $where[] = 'pg.tanggal_pengembalian >= ?';
            $params[] = $dari . ' 00:00:00';
        }

        if ($sampai !== null) {
            $where[] = 'pg.tanggal_pengembalian < ?';
            $params[] = (new DateTimeImmutable($sampai))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        }

        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    // Semua pengembalian (untuk halaman riwayat admin), bisa dicari dengan nama/username/kode unit
    // dan dibatasi periode tanggal pengembalian.
    public function semua(string $q = '', ?string $dari = null, ?string $sampai = null): array
    {
        [$where, $params] = $this->filter($q, $dari, $sampai);

        $sql = "SELECT pg.id_pengembalian, pg.id_peminjaman, pg.tanggal_pengembalian, pg.catatan,
                       ad.nama AS nama_admin, pm.nama AS nama_peminjam,
                       GROUP_CONCAT(CONCAT(un.kode_unit, ' (', REPLACE(dp.kondisi_saat_kembali, '_', ' '), ')')
                                    ORDER BY un.kode_unit SEPARATOR ', ') AS unit_kembali
                " . self::DARI_RIWAYAT . $where . '
                GROUP BY pg.id_pengembalian, pg.id_peminjaman, pg.tanggal_pengembalian, pg.catatan, ad.nama, pm.nama
                ORDER BY pg.tanggal_pengembalian DESC, pg.id_pengembalian DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Rekap untuk filter yang sama dengan semua():
     * jumlah transaksi pengembalian, jumlah unit, dan jumlah unit per kondisi saat kembali.
     * Kondisi dihitung per unit (baris detail_pengembalian), bukan per transaksi.
     */
    public function rekap(string $q = '', ?string $dari = null, ?string $sampai = null): array
    {
        [$where, $params] = $this->filter($q, $dari, $sampai);

        $sql = "SELECT COUNT(DISTINCT pg.id_pengembalian) AS total_transaksi,
                       COUNT(*) AS total_unit,
                       SUM(dp.kondisi_saat_kembali = 'baik') AS baik,
                       SUM(dp.kondisi_saat_kembali = 'rusak') AS rusak,
                       SUM(dp.kondisi_saat_kembali = 'perlu_perbaikan') AS perlu_perbaikan
                " . self::DARI_RIWAYAT . $where;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch() ?: [];

        return [
            'total_transaksi' => (int)($r['total_transaksi'] ?? 0),
            'total_unit'      => (int)($r['total_unit'] ?? 0),
            'baik'            => (int)($r['baik'] ?? 0),
            'rusak'           => (int)($r['rusak'] ?? 0),
            'perlu_perbaikan' => (int)($r['perlu_perbaikan'] ?? 0),
        ];
    }
}