<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;
use App\Models\AuditLogModel;
use App\Services\ArenaService;

class SpvOperasional extends BaseController
{
    public function rekap()
    {
        $db            = ArenaRepository::db();
        $selectedDate  = (string) ($this->request->getGet('tanggal') ?: date('Y-m-d'));
        if (! ArenaService::isValidDate($selectedDate)) {
            $selectedDate = date('Y-m-d');
        }
        $selectedShift = (string) ($this->request->getGet('shift') ?: 'Semua Shift');

        $shifts    = ['Shift Pagi', 'Shift Siang', 'Shift Malam'];
        $allOrders = ArenaRepository::getOrders();
        $recapRows = [];

        $verifRows = $db->table('shift_verifications sv')
            ->select('sv.*, u.name AS verifier_name')
            ->join('users u', 'u.id = sv.verified_by', 'left')
            ->where('sv.verification_date', $selectedDate)
            ->get()->getResultArray();
        $verifMap = [];
        foreach ($verifRows as $vr) {
            $verifMap[$vr['shift']] = [
                'status'                 => $vr['status'],
                'verified_by'            => $vr['verifier_name'],
                'verified_at'            => ArenaRepository::formatTimeWib($vr['verified_at']),
                'pending_count_snapshot' => (int) ($vr['pending_count_snapshot'] ?? 0),
                'warning_acknowledged'   => (bool) ($vr['warning_acknowledged'] ?? false),
            ];
        }

        $totalPendingSelected = 0;
        foreach ($shifts as $shiftName) {
            if ($selectedShift !== 'Semua Shift' && $selectedShift !== $shiftName) {
                continue;
            }
            $txCount      = 0;
            $txTotal      = 0;
            $pendingCount = 0;
            foreach ($allOrders as $o) {
                if ($o['tanggal'] !== $selectedDate || $o['shift'] !== $shiftName) {
                    continue;
                }
                if ($o['payment_status'] === 'Lunas') {
                    $txCount++;
                    $txTotal += (int) $o['total_amount'];
                } elseif ($o['payment_status'] === 'Menunggu Pembayaran' && $o['order_status'] !== 'Dibatalkan') {
                    $pendingCount++;
                }
            }
            $totalPendingSelected += $pendingCount;
            $verif = $verifMap[$shiftName] ?? [
                'status'                 => 'Menunggu Verifikasi',
                'verified_by'            => null,
                'verified_at'            => null,
                'pending_count_snapshot' => 0,
                'warning_acknowledged'   => false,
            ];

            $recapRows[] = [
                'shift'         => $shiftName,
                'tx_count'      => $txCount,
                'tx_total'      => $txTotal,
                'pending_count' => $pendingCount,
                'status'        => $verif['status'],
                'verified_by'   => $verif['verified_by'],
                'verified_at'   => $verif['verified_at'],
                'warning_ack'   => $verif['warning_acknowledged'],
            ];
        }

        return view('spv_operasional/rekap', [
            'title'         => 'Rekap Transaksi Harian - SPV Operasional',
            'activeTab'     => 'rekap',
            'selectedDate'  => $selectedDate,
            'selectedShift' => $selectedShift,
            'recapRows'     => $recapRows,
            'totalPending'  => $totalPendingSelected,
        ]);
    }

    public function verify()
    {
        $db    = ArenaRepository::db();
        $user  = session('current_user');
        $date  = (string) ($this->request->getPost('tanggal') ?: date('Y-m-d'));
        $shift = (string) $this->request->getPost('shift');
        $ack   = (bool) $this->request->getPost('ack_pending');

        if (! ArenaService::isValidDate($date)) {
            return redirect()->to('/spv-operasional/rekap')->with('error', 'Tanggal rekap tidak valid.');
        }

        $now     = date('Y-m-d H:i:s');
        $targets = ($shift === 'Semua Shift' || $shift === '')
            ? ['Shift Pagi', 'Shift Siang', 'Shift Malam']
            : [$shift];

        $validShifts = ['Shift Pagi', 'Shift Siang', 'Shift Malam'];
        $allOrders   = ArenaRepository::getOrders();
        $verifiedAny = 0;
        $skippedDup  = 0;

        foreach ($targets as $s) {
            if (! in_array($s, $validShifts, true)) {
                continue;
            }

            $existing = $db->table('shift_verifications')
                ->where('verification_date', $date)
                ->where('shift', $s)
                ->get()->getRowArray();

            if ($existing && $existing['status'] === 'Terverifikasi') {
                $skippedDup++;
                continue;
            }

            $txCount = 0;
            $txTotal = 0;
            $pending = 0;
            foreach ($allOrders as $o) {
                if ($o['tanggal'] !== $date || $o['shift'] !== $s) {
                    continue;
                }
                if ($o['payment_status'] === 'Lunas') {
                    $txCount++;
                    $txTotal += (int) $o['total_amount'];
                } elseif ($o['payment_status'] === 'Menunggu Pembayaran' && $o['order_status'] !== 'Dibatalkan') {
                    $pending++;
                }
            }

            // Require explicit SPV acknowledgement when unconfirmed/pending payments exist
            if ($pending > 0 && ! $ack) {
                return redirect()->to('/spv-operasional/rekap?tanggal=' . urlencode($date) . '&shift=' . urlencode($shift ?: 'Semua Shift'))
                    ->with('error', 'Terdapat ' . $pending . ' transaksi Menunggu Pembayaran pada ' . $s . '. Centang konfirmasi kesadaran peringatan sebelum memverifikasi.');
            }

            $payload = [
                'status'                 => 'Terverifikasi',
                'tx_count_snapshot'      => $txCount,
                'tx_total_snapshot'      => $txTotal,
                'pending_count_snapshot' => $pending,
                'warning_acknowledged'   => $pending > 0 ? 1 : 0,
                'verified_by'            => (int) $user['db_id'],
                'verified_at'            => $now,
                'updated_at'             => $now,
            ];

            if ($existing) {
                $db->table('shift_verifications')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $payload['verification_date'] = $date;
                $payload['shift']             = $s;
                $payload['created_at']        = $now;
                $db->table('shift_verifications')->insert($payload);
            }

            AuditLogModel::record((int) $user['db_id'], 'verify_shift_recap', 'shift_verification', $date . ':' . $s, [
                'tx_count' => $txCount,
                'tx_total' => $txTotal,
                'pending'  => $pending,
                'ack'      => $ack,
            ]);
            $verifiedAny++;
        }

        if ($verifiedAny === 0 && $skippedDup > 0) {
            return redirect()->to('/spv-operasional/rekap?tanggal=' . urlencode($date) . '&shift=' . urlencode($shift ?: 'Semua Shift'))
                ->with('error', 'Shift yang dipilih pada tanggal ' . $date . ' sudah berstatus Terverifikasi.');
        }

        return redirect()->to('/spv-operasional/rekap?tanggal=' . urlencode($date) . '&shift=' . urlencode($shift ?: 'Semua Shift'))
            ->with('success', 'Rekap transaksi ' . ($shift ?: 'semua shift') . ' tanggal ' . $date . ' berhasil diverifikasi.');
    }
}
