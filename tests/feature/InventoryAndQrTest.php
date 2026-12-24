<?php

namespace Tests\Feature;

use App\Services\ArenaService;
use Tests\Support\SkyRinkTestCase;

final class InventoryAndQrTest extends SkyRinkTestCase
{
    public function testInventoryDeductionCancellationAndIdempotentRestoration(): void
    {
        $andiId     = $this->userDbId('andi.customer');
        $futureDate = date('Y-m-d', strtotime('+5 days'));

        $glovesBefore = (int) $this->db->table('accessories')->where('accessory_code', 'ACC-1')->get()->getRowArray()['stock'];
        $aidBefore    = (int) $this->db->table('skating_aids')->where('aid_code', 'AID-1')->get()->getRowArray()['allocated_count'];
        $lkrBefore    = (int) $this->db->table('lockers')->where('locker_code', 'LKR-1')->get()->getRowArray()['allocated_count'];
        $shoeBefore   = (int) $this->db->table('shoes')->where('size', '39')->get()->getRowArray()['reserved_count'];

        $ord = ArenaService::createOrder([
            'actor_db_id'   => $andiId,
            'user_db_id'    => $andiId,
            'customer_name' => 'Andi',
            'source'        => 'Online',
            'tanggal'       => $futureDate,
            'session_code'  => 'SES-3',
            'tickets'       => [['shoe_size' => '39', 'aid_code' => 'AID-1', 'locker_code' => 'LKR-1']],
            'gloves_qty'    => 2,
            'socks_qty'     => 0,
        ]);
        $this->assertTrue($ord['ok']);

        $this->assertSame($glovesBefore - 2, (int) $this->db->table('accessories')->where('accessory_code', 'ACC-1')->get()->getRowArray()['stock']);
        $this->assertSame($aidBefore + 1, (int) $this->db->table('skating_aids')->where('aid_code', 'AID-1')->get()->getRowArray()['allocated_count']);
        $this->assertSame($lkrBefore + 1, (int) $this->db->table('lockers')->where('locker_code', 'LKR-1')->get()->getRowArray()['allocated_count']);
        $this->assertSame($shoeBefore + 1, (int) $this->db->table('shoes')->where('size', '39')->get()->getRowArray()['reserved_count']);

        $cancel1 = ArenaService::releaseOrderResources($ord['order_db_id'], 'Dibatalkan', $andiId, 'test_cancel');
        $this->assertTrue($cancel1['ok']);
        $this->assertSame($glovesBefore, (int) $this->db->table('accessories')->where('accessory_code', 'ACC-1')->get()->getRowArray()['stock']);

        // Repeated cancel is idempotent and must NOT double-restore inventory
        $cancel2 = ArenaService::releaseOrderResources($ord['order_db_id'], 'Dibatalkan', $andiId, 'test_cancel_dup');
        $this->assertTrue($cancel2['ok']);
        $this->assertFalse($cancel2['quota_released']);
        $this->assertFalse($cancel2['inventory_restored']);
        $this->assertSame($glovesBefore, (int) $this->db->table('accessories')->where('accessory_code', 'ACC-1')->get()->getRowArray()['stock']);
    }

    public function testQrValidationReuseRejectionAndCustomerOwnershipIdor(): void
    {
        $opId = $this->userDbId('bima.rink');

        // All seeded tickets have unique non-empty opaque qr_tokens
        $tokens = array_column($this->db->table('tickets')->select('qr_token')->get()->getResultArray(), 'qr_token');
        $this->assertSame(count($tokens), count(array_unique($tokens)));

        // Unpaid ticket (ORD-001 / TKT-001) rejected
        $unpaid = ArenaService::validateTicket($this->seededTicketCode('001'), $opId);
        $this->assertFalse($unpaid['valid']);

        // Invalid token rejected
        $invalid = ArenaService::validateTicket('NON-EXISTENT-TOKEN', $opId);
        $this->assertFalse($invalid['valid']);

        // Valid paid ticket (Sari's TKT-002) succeeds once via opaque qr_token
        $tkt2 = $this->db->table('tickets')->where('ticket_code', $this->seededTicketCode('002'))->get()->getRowArray();
        $this->assertStringNotContainsString('sari', strtolower($tkt2['qr_token']));
        $this->assertStringNotContainsString('@', $tkt2['qr_token']);

        $ok = ArenaService::validateTicket($tkt2['qr_token'], $opId);
        $this->assertTrue($ok['valid']);

        // Second redemption rejected
        $reuse = ArenaService::validateTicket($tkt2['qr_token'], $opId);
        $this->assertFalse($reuse['valid']);

        // Customer IDOR: Andi blocked from Sari's ticket print & QR endpoints
        $andi = $this->userSession('andi.customer');
        $idorPrint = $this->withSession($andi)->get('/customer/tiket/' . $tkt2['ticket_code']);
        $idorPrint->assertRedirectTo('/customer/pembayaran');
        $idorPrint->assertSessionHas('error');

        $idorQr = $this->withSession($andi)->get('/customer/qr/' . $tkt2['ticket_code']);
        $idorQr->assertStatus(404);
    }

    public function testShoeBorrowReturnAndDuplicateProtection(): void
    {
        $opId    = $this->userDbId('bima.rink');
        $tktCode = $this->seededTicketCode('004'); // Paid, no active rental

        $borrow = ArenaService::borrowShoe('Walk-In #2', '38', 'SKT-38-01', $tktCode, $opId);
        $this->assertTrue($borrow['ok']);

        // Duplicate borrow on same ticket blocked
        $dupBorrow = ArenaService::borrowShoe('Walk-In #2', '38', 'SKT-38-02', $tktCode, $opId);
        $this->assertFalse($dupBorrow['ok']);

        // Fake rental return blocked
        $fakeRet = ArenaService::returnShoe('RNT-DOES-NOT-EXIST', $opId);
        $this->assertFalse($fakeRet['ok']);

        // Valid return closes active rental
        $ret = ArenaService::returnShoe($borrow['rental_code'], $opId);
        $this->assertTrue($ret['ok']);

        // Duplicate return blocked
        $dupRet = ArenaService::returnShoe($borrow['rental_code'], $opId);
        $this->assertFalse($dupRet['ok']);
    }
}
