<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;

class Owner extends BaseController
{
    private const ALLOWED_PERIODS = ['Hari Ini', 'Bulan Ini', 'Semua Periode'];
    private const ALLOWED_INFO    = ['Keuangan & Pengunjung', 'Statistik Transaksi', 'Ringkasan Lengkap'];

    /**
     * UI-15: Dashboard Laporan Keuangan & Jumlah Pengunjung (UC-16 / FR-08).
     * Read-only monitoring for Owner with F-22 focus filtering and Manager verification status.
     */
    public function laporan()
    {
        $period = (string) ($this->request->getGet('periode') ?: 'Semua Periode');
        if (! in_array($period, self::ALLOWED_PERIODS, true)) {
            $period = 'Semua Periode';
        }

        $info = (string) ($this->request->getGet('info') ?: 'Keuangan & Pengunjung');
        if (! in_array($info, self::ALLOWED_INFO, true)) {
            $info = 'Keuangan & Pengunjung';
        }

        $summary   = ArenaRepository::computeSummary($period);
        $analytics = ArenaRepository::getAnalyticsData($period);

        $db              = ArenaRepository::db();
        $periodRows      = [];
        $verificationsBy = [];
        foreach (self::ALLOWED_PERIODS as $p) {
            $periodRows[$p] = ArenaRepository::computeSummary($p);
            $pKey           = ArenaRepository::getPeriodKey($p);
            $vr             = $db->table('report_verifications rv')
                ->select('rv.status, rv.verified_at, u.name AS verifier_name')
                ->join('users u', 'u.id = rv.verified_by', 'left')
                ->where('rv.period', $p)
                ->where('rv.period_key', $pKey)
                ->get()->getRowArray();

            $verificationsBy[$p] = $vr ? [
                'status'      => $vr['status'],
                'verified_by' => $vr['verifier_name'],
                'verified_at' => ArenaRepository::formatDateTime($vr['verified_at']),
            ] : [
                'status'      => 'Menunggu Verifikasi',
                'verified_by' => null,
                'verified_at' => null,
            ];
        }

        return view('owner/laporan', [
            'title'          => 'Dashboard Laporan - Owner',
            'activeTab'      => 'laporan',
            'period'         => $period,
            'info'           => $info,
            'summary'        => $summary,
            'analytics'      => $analytics,
            'periodRows'     => $periodRows,
            'verif'          => $verificationsBy[$period],
            'verifications'  => $verificationsBy,
            'allowedPeriods' => self::ALLOWED_PERIODS,
            'allowedInfo'    => self::ALLOWED_INFO,
        ]);
    }
}
