<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Partial View: Timeline Pelacakan Progres Usulan (Tracking Resi)
 * Parameter yang diharapkan:
 * - $track_status : string status saat ini (Draft/draft, Diajukan/diajukan, Direvisi/revisi, Diverifikasi/disetujui, Ditetapkan, Ditolak/ditolak)
 * - $track_mode   : 'standar' (4 tahap: Draft -> Diajukan -> Diverifikasi -> Ditetapkan) atau 'rkbmd' (3 tahap: Draft -> Diajukan -> Disetujui BKAD)
 * - $track_dates  : array opsional ['draft' => ..., 'diajukan' => ..., 'diverifikasi' => ..., 'ditetapkan' => ...]
 */
$rawStatus = strtolower(trim((string) ($track_status ?? 'draft')));
$mode      = $track_mode ?? 'standar';
$dates     = is_array($track_dates ?? NULL) ? $track_dates : [];

$isRevisi  = in_array($rawStatus, ['direvisi', 'revisi'], TRUE);
$isDitolak = ($rawStatus === 'ditolak');

if ($mode === 'rkbmd') {
    $steps = [
        ['key' => 'draft',        'label' => 'Draft SKPD',        'icon' => 'bi-pencil-square'],
        ['key' => 'diajukan',     'label' => 'Diajukan ke BKAD',  'icon' => 'bi-send-fill'],
        ['key' => 'diverifikasi', 'label' => 'Disetujui BKAD',    'icon' => 'bi-patch-check-fill'],
    ];
    $currentIdx = 0;
    if ($rawStatus === 'diajukan') $currentIdx = 1;
    elseif ($isRevisi || $isDitolak) $currentIdx = 1;
    elseif (in_array($rawStatus, ['disetujui', 'diverifikasi', 'ditetapkan'], TRUE)) $currentIdx = 2;
} else {
    $steps = [
        ['key' => 'draft',        'label' => 'Draft SKPD',        'icon' => 'bi-pencil-square'],
        ['key' => 'diajukan',     'label' => 'Diajukan ke BKAD',  'icon' => 'bi-send-fill'],
        ['key' => 'diverifikasi', 'label' => 'Diverifikasi BKAD', 'icon' => 'bi-check2-circle'],
        ['key' => 'ditetapkan',   'label' => 'Ditetapkan',        'icon' => 'bi-award-fill'],
    ];
    $currentIdx = 0;
    if ($rawStatus === 'diajukan') $currentIdx = 1;
    elseif ($isRevisi || $isDitolak) $currentIdx = 2;
    elseif ($rawStatus === 'diverifikasi') $currentIdx = 2;
    elseif ($rawStatus === 'ditetapkan') $currentIdx = 3;
}
?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3 px-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="small fw-bold text-uppercase text-muted">
                <i class="bi bi-signpost-split-fill text-primary me-1"></i> Pelacakan Status Usulan
            </span>
            <?php if ($isRevisi): ?>
                <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Revisi SKPD</span>
            <?php elseif ($isDitolak): ?>
                <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i>Usulan Ditolak</span>
            <?php elseif ($currentIdx === count($steps) - 1): ?>
                <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Proses Selesai</span>
            <?php else: ?>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Sedang Berjalan</span>
            <?php endif; ?>
        </div>

        <div class="row g-2 text-center position-relative">
            <?php foreach ($steps as $i => $st):
                $isDone   = ($i < $currentIdx) || ($i === $currentIdx && !$isRevisi && !$isDitolak && $i === count($steps) - 1);
                $isActive = ($i === $currentIdx && !$isDone);
                $circleCls = 'bg-light text-muted border';
                $textCls   = 'text-muted';

                if ($isDone) {
                    $circleCls = 'bg-success text-white border-success';
                    $textCls   = 'text-success fw-semibold';
                } elseif ($isActive && $isDitolak) {
                    $circleCls = 'bg-danger text-white border-danger';
                    $textCls   = 'text-danger fw-bold';
                } elseif ($isActive && $isRevisi) {
                    $circleCls = 'bg-warning text-dark border-warning';
                    $textCls   = 'text-warning fw-bold';
                } elseif ($isActive) {
                    $circleCls = 'bg-primary text-white border-primary shadow-sm';
                    $textCls   = 'text-primary fw-bold';
                }
                $colClass = (count($steps) === 3) ? 'col-4' : 'col-6 col-md-3';
                $dateText = !empty($dates[$st['key']]) ? $dates[$st['key']] : '';
            ?>
            <div class="<?= $colClass ?>">
                <div class="d-flex flex-column align-items-center">
                    <div class="rounded-circle border d-flex align-items-center justify-content-center mb-1.5 <?= $circleCls ?>"
                         style="width: 38px; height: 38px; font-size: 16px;">
                        <i class="bi <?= $isDone ? 'bi-check-lg' : ($isActive && $isDitolak ? 'bi-x-lg' : ($isActive && $isRevisi ? 'bi-arrow-repeat' : $st['icon'])) ?>"></i>
                    </div>
                    <div class="small <?= $textCls ?>" style="line-height: 1.25;">
                        <?= ($i + 1) ?>. <?= e($st['label']) ?>
                    </div>
                    <?php if ($dateText !== ''): ?>
                        <small class="text-muted font-monospace mt-0.5" style="font-size: 10.5px;"><?= e($dateText) ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
