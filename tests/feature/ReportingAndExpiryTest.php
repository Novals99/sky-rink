<?php

namespace Tests\Feature;

use App\Services\ArenaService;
use Tests\Support\SkyRinkTestCase;

final class ReportingAndExpiryTest extends SkyRinkTestCase
{
    public function testSpvRecapPendingWarningAndAcknowledgementPolicy(): void
    {
        $spv   = $this->userSession('fajar.spv');
        $today = date('Y-m-d');

        // Seeded ORD-001 is Pending in Shift Siang today
        $page = $this->withSession($spv)->get("/spv-operasional/rekap?tanggal={$today}&shift=Shift+Siang");
        $page->assertOK();
        $page->assertSee('Peringatan Pembayaran Tertunda');

        // Blocked without ack_pending
        $blocked = $this->postCsrf('/spv-operasional/rekap/verify', [
            'tanggal' => $today,
            'shift'   => 'Shift Siang',
        ], $spv);
        $blocked->assertSessionHas('error');

        // Allowed with explicit ack_pending (preserves approved acknowledgement policy)
        $acked = $this->postCsrf('/spv-operasional/rekap/verify', [
            'tanggal'     => $today,
            'shift'       => 'Shift Siang',
            'ack_pending' => '1',
        ], $spv);
        $acked->assertSessionHas('success');

        // Duplicate verification rejected
        $dup = $this->postCsrf('/spv-operasional/rekap/verify', [
            'tanggal'     => $today,
            'shift'       => 'Shift Siang',
            'ack_pending' => '1',
        ], $spv);
        $dup->assertSessionHas('error');
    }

    public function testManagerRejectsArbitraryPeriodAndOwnerFilterSwitchesData(): void
    {
        $mgr = $this->userSession('rina.manager');
        $badPeriod = $this->postCsrf('/manager/laporan/verify', [
            'periode' => 'Arbitrary Period 2099',
        ], $mgr);
        $badPeriod->assertRedirectTo('/manager/laporan');
        $badPeriod->assertSessionHas('error');

        $owner = $this->userSession('citra.owner');

        $fin = $this->withSession($owner)->get('/owner/laporan?periode=Bulan+Ini&info=Keuangan+%26+Pengunjung');
        $fin->assertOK();
        $fin->assertSee('Terverifikasi');
        $fin->assertSee('Rina Kusuma');
        $fin->assertSee('Okupansi Pengunjung per Sesi');
        $fin->assertDontSee('Rincian Transaksi per Metode');

        $tx = $this->withSession($owner)->get('/owner/laporan?periode=Semua+Periode&info=Statistik+Transaksi');
        $tx->assertOK();
        $tx->assertSee('Menunggu Verifikasi');
        $tx->assertSee('Rincian Transaksi per Metode');
        $tx->assertDontSee('Okupansi Pengunjung per Sesi');
    }

    public function testReservationExpirationReleasesQuotaPreservesPaidAndIsIdempotent(): void
    {
        $andiId     = $this->userDbId('andi.customer');
        $futureDate = date('Y-m-d', strtotime('+10 days'));

        $ord = ArenaService::createOrder([
            'actor_db_id'   => $andiId,
            'user_db_id'    => $andiId,
            'customer_name' => 'Andi',
            'source'        => 'Online',
            'tanggal'       => $futureDate,
            'session_code'  => 'SES-3',
            'tickets'       => [['shoe_size' => '39']],
        ]);
        $this->assertTrue($ord['ok']);

        // Force order into expired state
        $this->db->table('orders')->where('id', $ord['order_db_id'])->update([
            'expires_at' => date('Y-m-d H:i:s', time() - 3600),
        ]);

        $count1 = ArenaService::expirePendingOrders();
        $this->assertSame(1, $count1);

        $row = $this->db->table('orders')->where('id', $ord['order_db_id'])->get()->getRowArray();
        $this->assertSame('Dibatalkan', $row['status']);

        $slot = $this->db->table('session_slots ss')
            ->join('skating_sessions s', 's.id = ss.skating_session_id')
            ->where('s.session_code', 'SES-3')
            ->where('ss.slot_date', $futureDate)
            ->get()->getRowArray();
        $this->assertSame(0, (int) $slot['filled']);

        // Paid seeded orders remain untouched
        $paid = $this->db->table('orders')->where('order_code', $this->seededOrderCode('002'))->get()->getRowArray();
        $this->assertSame('Lunas', $paid['status']);

        // Idempotent second run
        $count2 = ArenaService::expirePendingOrders();
        $this->assertSame(0, $count2);
    }
}
