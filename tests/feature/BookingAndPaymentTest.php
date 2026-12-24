<?php

namespace Tests\Feature;

use App\Services\ArenaService;
use Tests\Support\SkyRinkTestCase;

final class BookingAndPaymentTest extends SkyRinkTestCase
{
    public function testValidMultiTicketBookingUsesDbPricingAndIgnoresClientPrice(): void
    {
        $futureDate = date('Y-m-d', strtotime('+7 days'));
        $andiId     = $this->userDbId('andi.customer');

        $isWeekend = (int) date('N', strtotime($futureDate)) >= 6;
        $unit      = $isWeekend ? 160000 : 125000;
        // 2 tickets + AID-1 (35k) + LKR-1 (20k) + 2 gloves (50k) + 1 sock (15k)
        $expected  = (2 * $unit) + 35000 + 20000 + 50000 + 15000;

        $res = ArenaService::createOrder([
            'actor_db_id'   => $andiId,
            'user_db_id'    => $andiId,
            'customer_name' => 'Andi Wijaya',
            'source'        => 'Online',
            'tanggal'       => $futureDate,
            'session_code'  => 'SES-3',
            'tickets'       => [
                ['shoe_size' => '38', 'aid_code' => 'AID-1', 'locker_code' => 'none'],
                ['shoe_size' => '40', 'aid_code' => 'none',  'locker_code' => 'LKR-1'],
            ],
            'gloves_qty'    => 2,
            'socks_qty'     => 1,
            'total_amount'  => 1, // ignored tampered field
            'unit_price'    => 1, // ignored tampered field
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame($expected, $res['total_amount']);

        $details = $this->db->table('order_details')->where('order_id', $res['order_db_id'])->get()->getResultArray();
        $this->assertCount(2, $details);
        $this->assertSame(['38', '40'], array_column($details, 'requested_shoe_size'));

        $slot = $this->db->table('session_slots ss')
            ->join('skating_sessions s', 's.id = ss.skating_session_id')
            ->where('s.session_code', 'SES-3')
            ->where('ss.slot_date', $futureDate)
            ->get()->getRowArray();
        $this->assertSame(2, (int) $slot['filled']);
    }

    public function testInvalidPastDateInactiveSessionAndInsufficientQuotaRejected(): void
    {
        $andiId = $this->userDbId('andi.customer');

        $past = ArenaService::createOrder([
            'actor_db_id' => $andiId, 'user_db_id' => $andiId, 'customer_name' => 'Andi',
            'source' => 'Online', 'tanggal' => '2020-01-01', 'session_code' => 'SES-3',
            'tickets' => [['shoe_size' => '39']],
        ]);
        $this->assertFalse($past['ok']);

        $badDate = ArenaService::createOrder([
            'actor_db_id' => $andiId, 'user_db_id' => $andiId, 'customer_name' => 'Andi',
            'source' => 'Online', 'tanggal' => '2027-02-30', 'session_code' => 'SES-3',
            'tickets' => [['shoe_size' => '39']],
        ]);
        $this->assertFalse($badDate['ok']);

        $inactive = ArenaService::createOrder([
            'actor_db_id' => $andiId, 'user_db_id' => $andiId, 'customer_name' => 'Andi',
            'source' => 'Online', 'tanggal' => date('Y-m-d'), 'session_code' => 'SES-1',
            'tickets' => [['shoe_size' => '39']],
        ]);
        $this->assertFalse($inactive['ok']);

        $full = ArenaService::createOrder([
            'actor_db_id' => $andiId, 'user_db_id' => $andiId, 'customer_name' => 'Andi',
            'source' => 'Online', 'tanggal' => date('Y-m-d'), 'session_code' => 'SES-2',
            'tickets' => [['shoe_size' => '39']],
        ]);
        $this->assertFalse($full['ok']);
    }

    public function testKasirPaymentConfirmationDuplicateRejectionAndMethodValidation(): void
    {
        $kasirId   = $this->userDbId('ayu.kasir');
        $orderCode = $this->seededOrderCode('001'); // Pending QRIS

        $ok = ArenaService::confirmOrderPayment($orderCode, 'Lunas', $kasirId, false);
        $this->assertTrue($ok['ok']);

        $dup = ArenaService::confirmOrderPayment($orderCode, 'Lunas', $kasirId, false);
        $this->assertFalse($dup['ok']);

        $revert = ArenaService::confirmOrderPayment($orderCode, 'Gagal', $kasirId, false);
        $this->assertFalse($revert['ok']);

        // Customer cannot choose invalid payment method
        $andi = $this->userSession('andi.customer');
        $badMethod = $this->postCsrf('/customer/pembayaran', [
            'order_id'       => $orderCode,
            'action'         => 'choose_method',
            'payment_method' => 'CryptoScam',
        ], $andi);
        $badMethod->assertSessionHas('error');
    }

    public function testWalkinOrderRequiresPaymentMethodBeforeConfirmation(): void
    {
        $kasirId = $this->userDbId('ayu.kasir');
        $created = ArenaService::createOrder([
            'actor_db_id'   => $kasirId,
            'user_db_id'    => null,
            'customer_name' => 'Walk-In Test',
            'source'        => 'Walk-In',
            'tanggal'       => date('Y-m-d', strtotime('+3 days')),
            'session_code'  => 'SES-3',
            'tickets'       => [['shoe_size' => '39']],
        ]);
        $this->assertTrue($created['ok']);

        // Require payment method before Lunas
        $noMethod = ArenaService::confirmOrderPayment($created['order_code'], 'Lunas', $kasirId, true);
        $this->assertFalse($noMethod['ok']);

        $this->db->table('payments')->where('order_id', $created['order_db_id'])->update(['method' => 'Cash']);
        $paid = ArenaService::confirmOrderPayment($created['order_code'], 'Lunas', $kasirId, true);
        $this->assertTrue($paid['ok']);
    }
}
