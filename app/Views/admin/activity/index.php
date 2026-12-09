<?php
$hasFilter = $q !== '' || $kategori !== '' || $tingkat !== '' || $dari !== '' || $sampai !== '';
?>
<div class="admin-page-head">
    <div>
        <h2>Log aktivitas</h2>
        <p>Rekam jejak keamanan dan aktivitas sistem: percobaan masuk, pembatasan akses, webhook yang ditolak, perubahan produk, pembayaran, dan tugas cron.</p>
    </div>
    <div class="admin-actions">
        <?php if ($ready): ?>
            <form action="<?= site_url('admin/log-aktivitas/bersihkan') ?>" method="post" data-confirm="Hapus log yang lebih lama dari <?= (int) $retentionDays ?> hari? Tindakan ini tidak bisa dibatalkan.">
                <?= csrf_field() ?>
                <button class="btn btn-ghost btn-small" type="submit">Bersihkan log lama</button>
            </form>
        <?php endif; ?>
        <a class="btn btn-ghost btn-small" href="<?= site_url('admin') ?>">Ringkasan</a>
    </div>
</div>

<?php if (! $ready): ?>
    <div class="alert-box" role="alert">
        <div>
            <strong>Tabel log aktivitas belum tersedia.</strong>
            Jalankan <code>php spark migrate</code> pada database website ini. Setelah migrasi, percobaan login, akses admin, webhook, cron, dan aktivitas penting lain akan tercatat otomatis di halaman ini.
        </div>
    </div>
<?php else: ?>
    <div class="stat-strip">
        <div class="stat-cell">
            <span class="stat-label">Kejadian hari ini</span>
            <strong class="stat-value"><?= (int) $summary['total'] ?></strong>
            <span class="stat-sub">Semua kategori sejak pukul 00.00</span>
        </div>
        <div class="stat-cell">
            <span class="stat-label">Peringatan</span>
            <strong class="stat-value"><?= (int) $summary['peringatan'] ?></strong>
            <span class="stat-sub">Perlu dipantau, belum tentu berbahaya</span>
        </div>
        <div class="stat-cell">
            <span class="stat-label">Bahaya</span>
            <strong class="stat-value"><?= (int) $summary['bahaya'] ?></strong>
            <span class="stat-sub">Kegagalan keamanan atau sistem</span>
        </div>
        <div class="stat-cell">
            <span class="stat-label">Keamanan</span>
            <strong class="stat-value"><?= (int) $summary['keamanan'] ?></strong>
            <span class="stat-sub">Login, akses, dan webhook</span>
        </div>
    </div>

    <form class="filters" action="<?= site_url('admin/log-aktivitas') ?>" method="get">
        <div class="field">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" value="<?= esc($q) ?>" placeholder="Pesan, aktor, IP, jalur, referensi">
        </div>

        <div class="field">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach (\App\Models\ActivityLogModel::KATEGORI as $opsi): ?>
                    <option value="<?= $opsi ?>" <?= $kategori === $opsi ? 'selected' : '' ?>><?= esc(activity_kategori_label($opsi)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="tingkat">Tingkat</label>
            <select id="tingkat" name="tingkat">
                <option value="">Semua tingkat</option>
                <?php foreach (\App\Models\ActivityLogModel::TINGKAT as $opsi): ?>
                    <option value="<?= $opsi ?>" <?= $tingkat === $opsi ? 'selected' : '' ?>><?= esc(activity_tingkat_label($opsi)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="<?= esc($dari) ?>">
        </div>

        <div class="field">
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>">
        </div>

        <button class="btn btn-primary" type="submit">Terapkan</button>
        <?php if ($hasFilter): ?>
            <a class="btn btn-quiet" href="<?= site_url('admin/log-aktivitas') ?>">Hapus filter</a>
        <?php endif; ?>
        <span class="filter-meta">Urut dari aktivitas terbaru.</span>
    </form>

    <?php if ($logs === []): ?>
        <div class="empty-state">
            <h3>Tidak ada log<?= $hasFilter ? ' untuk filter ini' : '' ?>.</h3>
            <p><?= $hasFilter ? 'Coba kata kunci lain, ubah rentang tanggal, atau hapus filter.' : 'Log akan muncul setelah ada percobaan login, akses admin, pembayaran, webhook, atau aktivitas cron.' ?></p>
            <?php if ($hasFilter): ?>
                <a class="btn btn-ghost btn-small" href="<?= site_url('admin/log-aktivitas') ?>">Lihat semua log</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table log-table">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Peristiwa</th>
                        <th scope="col">Aktor / IP</th>
                        <th scope="col">Jalur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $metadata = null;

                        if ($log['metadata'] !== null && $log['metadata'] !== '') {
                            $decoded = json_decode((string) $log['metadata'], true);
                            $metadata = json_encode(
                                $decoded ?? $log['metadata'],
                                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                            );

                            if ($metadata === false) {
                                $metadata = (string) $log['metadata'];
                            }
                        }
                        ?>
                        <tr>
                            <td class="num">
                                <?= tanggal_id($log['created_at']) ?>
                                <span class="cell-sub"><?= esc($log['metode'] ?? '-') ?></span>
                            </td>
                            <td>
                                <span class="chip chip-<?= activity_kategori_tone($log['kategori']) ?>"><?= esc(activity_kategori_label($log['kategori'])) ?></span>
                                <span class="chip chip-<?= activity_tingkat_tone($log['tingkat']) ?>"><?= esc(activity_tingkat_label($log['tingkat'])) ?></span>
                            </td>
                            <td>
                                <span class="cell-main"><?= esc(activity_peristiwa_label($log['peristiwa'])) ?></span>
                                <span class="cell-sub"><?= esc($log['pesan']) ?></span>
                                <?php if ($log['referensi'] !== null && $log['referensi'] !== ''): ?>
                                    <span class="cell-sub">Referensi: <?= esc($log['referensi']) ?></span>
                                <?php endif; ?>
                                <?php if ($metadata !== null): ?>
                                    <details class="log-detail">
                                        <summary>Metadata</summary>
                                        <pre><?= esc($metadata) ?></pre>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cell-main"><?= esc($log['aktor'] !== null && $log['aktor'] !== '' ? $log['aktor'] : '-') ?></span>
                                <span class="cell-sub"><?= esc($log['ip_address'] !== null && $log['ip_address'] !== '' ? $log['ip_address'] : 'IP tidak tercatat') ?></span>
                            </td>
                            <td>
                                <span class="log-path"><?= esc($log['path'] !== null && $log['path'] !== '' ? $log['path'] : '-') ?></span>
                                <?php if ($log['user_agent'] !== null && $log['user_agent'] !== ''): ?>
                                    <span class="cell-sub"><?= esc($log['user_agent']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php $pager->only(['q', 'kategori', 'tingkat', 'dari', 'sampai']); ?>
        <?= $pager->links('activity', 'default_full') ?>
    <?php endif; ?>
<?php endif; ?>
