<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;
use App\Services\ArenaService;
use App\Services\QrCodeService;

class Customer extends BaseController
{
    public function jadwal()
    {
        $selectedDate = (string) ($this->request->getGet('tanggal') ?: date('Y-m-d'));
        if (! ArenaService::isValidDate($selectedDate)) {
            $selectedDate = date('Y-m-d');
        }
        $sessions  = ArenaRepository::getSessionsForDate($selectedDate);
        $priceInfo = ArenaRepository::getTicketPriceForDate($selectedDate);

        return view('customer/jadwal', [
            'title'        => 'Jadwal Sesi & Sisa Kuota - Skyrink Ice Skating Arena',
            'activeTab'    => 'jadwal',
            'sessions'     => $sessions,
            'selectedDate' => $selectedDate,
            'priceInfo'    => $priceInfo,
        ]);
    }

    public function pesan()
    {
        $sessionCode  = (string) ($this->request->getGet('session') ?: 'SES-3');
        $selectedDate = (string) ($this->request->getGet('tanggal') ?: date('Y-m-d'));
        if (! ArenaService::isValidDate($selectedDate) || $selectedDate < date('Y-m-d')) {
            return redirect()->to('/customer/jadwal')->with('error', 'Tanggal kunjungan tidak valid atau sudah lewat.');
        }

        $sessions        = ArenaRepository::getSessionsForDate($selectedDate);
        $selectedSession = null;
        foreach ($sessions as $s) {
            if ($s['id'] === $sessionCode) {
                $selectedSession = $s;
                break;
            }
        }

        if (! $selectedSession) {
            return redirect()->to('/customer/jadwal')->with('error', 'Sesi tidak ditemukan.');
        }

        $remaining = max(0, (int) $selectedSession['quota'] - (int) $selectedSession['filled']);
        if ($selectedSession['status'] === 'Penuh' || $selectedSession['status'] === 'Sesi telah Selesai' || $remaining <= 0) {
            return redirect()->to('/customer/jadwal?tanggal=' . urlencode($selectedDate))
                ->with('error', 'Sesi yang dipilih tidak tersedia untuk pemesanan.');
        }

        return view('customer/pesan', [
            'title'           => 'Pemesanan Tiket & Item - Skyrink Ice Skating Arena',
            'activeTab'       => 'jadwal',
            'selectedSession' => $selectedSession,
            'selectedDate'    => $selectedDate,
            'remaining'       => $remaining,
            'priceInfo'       => ArenaRepository::getTicketPriceForDate($selectedDate),
            'inventory'       => ArenaRepository::getInventory(),
        ]);
    }

    public function storeBooking()
    {
        $user        = session('current_user');
        $sessionCode = (string) $this->request->getPost('session_id');
        $tanggal     = (string) $this->request->getPost('tanggal');
        $glovesQty   = (int) $this->request->getPost('gloves_qty');
        $socksQty    = (int) $this->request->getPost('socks_qty');

        // Support normalized per-ticket arrays (tickets[0][shoe_size], etc.)
        $postedTickets = $this->request->getPost('tickets');
        $tickets       = [];

        if (is_array($postedTickets) && ! empty($postedTickets)) {
            foreach ($postedTickets as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $tickets[] = [
                    'shoe_size'         => (string) ($item['shoe_size'] ?? ''),
                    'unknown_shoe_size' => ! empty($item['unknown_shoe_size']),
                    'aid_code'          => (string) ($item['aid_code'] ?? 'none'),
                    'locker_code'       => (string) ($item['locker_code'] ?? 'none'),
                ];
            }
        } else {
            // Legacy single-form fallback expanded into individual per-ticket rows
            $qty         = max(1, min(10, (int) $this->request->getPost('qty')));
            $unknownSize = (bool) $this->request->getPost('unknown_shoe_size');
            $shoeSize    = (string) ($this->request->getPost('shoe_size') ?: '39');
            $aidCode     = (string) ($this->request->getPost('skating_aid') ?: 'none');
            $lockerCode  = (string) ($this->request->getPost('locker') ?: 'none');

            for ($i = 0; $i < $qty; $i++) {
                $tickets[] = [
                    'shoe_size'         => $shoeSize,
                    'unknown_shoe_size' => $unknownSize,
                    'aid_code'          => ($i === 0) ? $aidCode : 'none',
                    'locker_code'       => ($i === 0) ? $lockerCode : 'none',
                ];
            }
        }

        $res = ArenaService::createOrder([
            'actor_db_id'   => (int) $user['db_id'],
            'user_db_id'    => (int) $user['db_id'],
            'customer_name' => $user['name'],
            'source'        => 'Online',
            'tanggal'       => $tanggal,
            'session_code'  => $sessionCode,
            'tickets'       => $tickets,
            'gloves_qty'    => $glovesQty,
            'socks_qty'     => $socksQty,
        ]);

        if (! $res['ok']) {
            return redirect()->to('/customer/pesan?session=' . urlencode($sessionCode) . '&tanggal=' . urlencode($tanggal))
                ->withInput()
                ->with('error', $res['error']);
        }

        return redirect()->to('/customer/pembayaran?order=' . urlencode($res['order_code']))
            ->with('success', 'Pesanan ' . $res['order_code'] . ' berhasil dicatat. Selesaikan pembayaran dalam ' . ArenaService::RESERVATION_TTL_MINUTES . ' menit.');
    }

    public function pembayaran()
    {
        $user           = session('current_user');
        $customerOrders = ArenaRepository::getOrders($user['id']);

        $selectedOrderId = (string) ($this->request->getGet('order') ?: '');
        $selectedOrder   = null;

        if ($selectedOrderId !== '') {
            foreach ($customerOrders as $o) {
                if ($o['order_id'] === $selectedOrderId) {
                    $selectedOrder = $o;
                    break;
                }
            }
        }

        if (! $selectedOrder && ! empty($customerOrders)) {
            $selectedOrder = $customerOrders[0];
        }

        // Attach genuine scannable QR SVG data URIs to paid tickets
        if ($selectedOrder && $selectedOrder['payment_status'] === 'Lunas') {
            foreach ($selectedOrder['tickets'] as &$t) {
                $t['qr_svg'] = QrCodeService::svgDataUri($t['qr_token'], 5);
            }
            unset($t);
        }

        $step = (string) ($this->request->getGet('step') ?: '');
        if ($selectedOrder && $step === '') {
            $step = ($selectedOrder['payment_method'] === 'Belum dipilih' && $selectedOrder['order_status'] === 'Pending')
                ? 'select_method'
                : 'status';
        }

        $qrisSvg = ($selectedOrder && $selectedOrder['payment_method'] === 'QRIS' && $selectedOrder['payment_status'] !== 'Lunas' && $selectedOrder['order_status'] !== 'Dibatalkan')
            ? QrCodeService::svgDataUri('SKYRINK-SIM-' . $selectedOrder['order_id'], 5)
            : null;

        return view('customer/pembayaran', [
            'title'         => 'Pembayaran & E-Ticket - Skyrink Ice Skating Arena',
            'activeTab'     => 'pembayaran',
            'orders'        => $customerOrders,
            'selectedOrder' => $selectedOrder,
            'step'          => $step,
            'qrisSvg'       => $qrisSvg,
        ]);
    }

    public function processPayment()
    {
        $db      = ArenaRepository::db();
        $user    = session('current_user');
        $orderId = (string) $this->request->getPost('order_id');
        $action  = (string) $this->request->getPost('action');
        $method  = (string) $this->request->getPost('payment_method');

        $orders = ArenaRepository::getOrders($user['id'], $orderId);
        if (empty($orders)) {
            return redirect()->to('/customer/pembayaran')->with('error', 'Pesanan tidak ditemukan.');
        }
        $order = $orders[0];

        if ($order['payment_status'] === 'Lunas') {
            return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
                ->with('error', 'Pembayaran yang sudah Lunas tidak dapat diubah.');
        }
        if ($order['order_status'] === 'Dibatalkan') {
            return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
                ->with('error', 'Pesanan telah dibatalkan atau kedaluwarsa.');
        }

        $now = date('Y-m-d H:i:s');
        if ($action === 'choose_method') {
            if (! in_array($method, ArenaService::ALLOWED_PAYMENT_METHODS, true)) {
                return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=select_method')
                    ->with('error', 'Metode pembayaran tidak valid.');
            }
            if ($order['payment_status'] === 'Gagal') {
                $retry = ArenaService::retryOrderPayment($order['order_db_id'], $method, (int) $user['db_id']);
                if (! $retry['ok']) {
                    return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
                        ->with('error', $retry['error']);
                }
            } else {
                $db->table('payments')->where('id', $order['payment_db_id'])->update([
                    'method'     => $method,
                    'updated_at' => $now,
                ]);
            }
            return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=confirm_method');
        }

        if ($action === 'confirm_payment') {
            if ($order['payment_status'] === 'Gagal') {
                $retry = ArenaService::retryOrderPayment($order['order_db_id'], $order['payment_method'], (int) $user['db_id']);
                if (! $retry['ok']) {
                    return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
                        ->with('error', $retry['error']);
                }
            }
            return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
                ->with('success', 'Konfirmasi metode ' . $order['payment_method'] . ' dicatat. Silakan selesaikan pembayaran dan cek status melalui Kasir.');
        }

        if ($action === 'reset_method') {
            if ($order['payment_status'] === 'Gagal') {
                return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=select_method');
            }
            $db->table('payments')->where('id', $order['payment_db_id'])->update([
                'method'     => 'Belum dipilih',
                'updated_at' => $now,
            ]);
            return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=select_method');
        }

        return redirect()->to('/customer/pembayaran')->with('error', 'Aksi pembayaran tidak valid.');
    }

    public function cancelOrder()
    {
        $user    = session('current_user');
        $orderId = (string) $this->request->getPost('order_id');
        $orders  = ArenaRepository::getOrders($user['id'], $orderId);

        if (empty($orders)) {
            return redirect()->to('/customer/pembayaran')->with('error', 'Pesanan tidak ditemukan.');
        }
        $order = $orders[0];

        $res = ArenaService::releaseOrderResources($order['order_db_id'], 'Dibatalkan', (int) $user['db_id'], 'customer_cancelled');
        if (! $res['ok']) {
            return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
                ->with('error', $res['error']);
        }

        return redirect()->to('/customer/pembayaran?order=' . urlencode($orderId) . '&step=status')
            ->with('success', 'Pesanan ' . $orderId . ' dibatalkan. Kuota sesi dan stok yang dicadangkan telah dikembalikan.');
    }

    public function printTicket(string $ticketCode)
    {
        $user   = session('current_user');
        $ticket = ArenaRepository::getTicketByCode($ticketCode);

        if (! $ticket || ($ticket['owner_user_code'] ?? '') !== $user['id']) {
            return redirect()->to('/customer/pembayaran')->with('error', 'E-Ticket tidak ditemukan atau Anda tidak memiliki akses.');
        }
        if ($ticket['payment_status'] !== 'Lunas' || $ticket['order_status'] !== 'Lunas') {
            return redirect()->to('/customer/pembayaran?order=' . urlencode($ticket['order_code']))
                ->with('error', 'E-Ticket belum diterbitkan karena pembayaran belum lunas.');
        }

        return view('tickets/print', [
            'title'  => 'Cetak E-Ticket ' . $ticket['ticket_code'],
            'ticket' => $ticket,
            'qrSvg'  => QrCodeService::svgDataUri($ticket['qr_token'], 7),
            'backUrl'=> '/customer/pembayaran?order=' . urlencode($ticket['order_code']) . '&step=status',
        ]);
    }

    public function qrImage(string $ticketCode)
    {
        $user   = session('current_user');
        $ticket = ArenaRepository::getTicketByCode($ticketCode);
        if (! $ticket || ($ticket['owner_user_code'] ?? '') !== $user['id'] || $ticket['payment_status'] !== 'Lunas') {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        return $this->response
            ->setHeader('Content-Type', 'image/png')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody(QrCodeService::pngBinary($ticket['qr_token'], 8));
    }
}
