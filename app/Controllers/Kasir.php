<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;
use App\Services\ArenaService;
use App\Services\QrCodeService;

class Kasir extends BaseController
{
    public function pembayaran()
    {
        $orders          = ArenaRepository::getOrders();
        $selectedOrderId = (string) ($this->request->getGet('order') ?: '');
        $selectedOrder   = null;

        if ($selectedOrderId !== '') {
            foreach ($orders as $o) {
                if ($o['order_id'] === $selectedOrderId) {
                    $selectedOrder = $o;
                    break;
                }
            }
        }

        if (! $selectedOrder) {
            foreach ($orders as $o) {
                if ($o['payment_status'] === 'Menunggu Pembayaran' && $o['order_status'] !== 'Dibatalkan') {
                    $selectedOrder = $o;
                    break;
                }
            }
            if (! $selectedOrder && ! empty($orders)) {
                $selectedOrder = $orders[0];
            }
        }

        if ($selectedOrder && $selectedOrder['payment_status'] === 'Lunas') {
            foreach ($selectedOrder['tickets'] as &$t) {
                $t['qr_svg'] = QrCodeService::svgDataUri($t['qr_token'], 5);
            }
            unset($t);
        }

        return view('kasir/pembayaran', [
            'title'         => 'Pembayaran & E-Ticket - Kasir',
            'activeTab'     => 'pembayaran',
            'orders'        => $orders,
            'selectedOrder' => $selectedOrder,
        ]);
    }

    public function confirmPayment()
    {
        $user    = session('current_user');
        $orderId = (string) $this->request->getPost('order_id');
        $status  = (string) $this->request->getPost('status');

        $res = ArenaService::confirmOrderPayment($orderId, $status, (int) $user['db_id'], false);
        if (! $res['ok']) {
            return redirect()->to('/kasir/pembayaran?order=' . urlencode($orderId))->with('error', $res['error']);
        }

        if ($status === 'Lunas') {
            return redirect()->to('/kasir/pembayaran?order=' . urlencode($orderId))
                ->with('success', 'Pembayaran ' . $orderId . ' berhasil dikonfirmasi. E-Ticket QR telah diterbitkan.');
        }

        return redirect()->to('/kasir/pembayaran?order=' . urlencode($orderId))
            ->with('error', 'Pembayaran ' . $orderId . ' ditandai Gagal dan kuota/reservasi telah dilepaskan.');
    }

    public function walkin()
    {
        $today   = date('Y-m-d');
        $step    = (string) ($this->request->getGet('step') ?: 'entry');
        $orderId = (string) ($this->request->getGet('order') ?: '');
        $printed = (bool) $this->request->getGet('printed');

        $selectedOrder = null;
        if ($orderId !== '') {
            $found         = ArenaRepository::getOrders(null, $orderId);
            $selectedOrder = $found[0] ?? null;
        }

        $qrisSvg = null;
        if ($selectedOrder && $selectedOrder['payment_method'] === 'QRIS' && $step === 'confirm') {
            $qrisSvg = QrCodeService::svgDataUri('SKYRINK-WALKIN-' . $selectedOrder['order_id'], 5);
        }
        if ($selectedOrder && $selectedOrder['payment_status'] === 'Lunas') {
            foreach ($selectedOrder['tickets'] as &$t) {
                $t['qr_svg'] = QrCodeService::svgDataUri($t['qr_token'], 4);
            }
            unset($t);
        }

        return view('kasir/walkin', [
            'title'         => 'Transaksi Walk-In - Kasir',
            'activeTab'     => 'walkin',
            'step'          => $step,
            'sessions'      => ArenaRepository::getSessionsForDate($today),
            'inventory'     => ArenaRepository::getInventory(),
            'priceInfo'     => ArenaRepository::getTicketPriceForDate($today),
            'today'         => $today,
            'selectedOrder' => $selectedOrder,
            'printed'       => $printed,
            'qrisSvg'       => $qrisSvg,
        ]);
    }

    public function processWalkin()
    {
        $db     = ArenaRepository::db();
        $user   = session('current_user');
        $action = (string) $this->request->getPost('action');
        $now    = date('Y-m-d H:i:s');

        if ($action === 'create_walkin') {
            $customerName  = trim((string) $this->request->getPost('customer_name')) ?: 'Pengunjung Walk-In';
            $sessionCode   = (string) $this->request->getPost('session_id');
            $glovesQty     = (int) $this->request->getPost('gloves_qty');
            $socksQty      = (int) $this->request->getPost('socks_qty');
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
                $qty        = max(1, min(10, (int) $this->request->getPost('qty')));
                $shoeSize   = (string) ($this->request->getPost('shoe_size') ?: '39');
                $aidCode    = (string) ($this->request->getPost('skating_aid') ?: 'none');
                $lockerCode = (string) ($this->request->getPost('locker') ?: 'none');
                for ($i = 0; $i < $qty; $i++) {
                    $tickets[] = [
                        'shoe_size'   => $shoeSize,
                        'aid_code'    => ($i === 0) ? $aidCode : 'none',
                        'locker_code' => ($i === 0) ? $lockerCode : 'none',
                    ];
                }
            }

            $res = ArenaService::createOrder([
                'actor_db_id'   => (int) $user['db_id'],
                'user_db_id'    => null,
                'customer_name' => $customerName,
                'source'        => 'Walk-In',
                'tanggal'       => date('Y-m-d'),
                'session_code'  => $sessionCode,
                'tickets'       => $tickets,
                'gloves_qty'    => $glovesQty,
                'socks_qty'     => $socksQty,
            ]);

            if (! $res['ok']) {
                return redirect()->to('/kasir/walkin')->with('error', $res['error']);
            }
            return redirect()->to('/kasir/walkin?step=method&order=' . urlencode($res['order_code']));
        }

        $orderId = (string) $this->request->getPost('order_id');
        $found   = ArenaRepository::getOrders(null, $orderId);
        if (empty($found)) {
            return redirect()->to('/kasir/walkin')->with('error', 'Transaksi walk-in tidak ditemukan.');
        }
        $order = $found[0];

        if ($order['payment_status'] === 'Lunas') {
            return redirect()->to('/kasir/walkin?step=paid&order=' . urlencode($orderId));
        }

        if ($action === 'select_method') {
            $method = (string) $this->request->getPost('payment_method');
            if (! in_array($method, ArenaService::ALLOWED_PAYMENT_METHODS, true)) {
                return redirect()->to('/kasir/walkin?step=method&order=' . urlencode($orderId))
                    ->with('error', 'Metode pembayaran tidak valid.');
            }
            if ($order['payment_status'] === 'Gagal') {
                $retry = ArenaService::retryOrderPayment($order['order_db_id'], $method, (int) $user['db_id']);
                if (! $retry['ok']) {
                    return redirect()->to('/kasir/walkin?step=method&order=' . urlencode($orderId))
                        ->with('error', $retry['error']);
                }
            } else {
                $db->table('payments')->where('id', $order['payment_db_id'])->update([
                    'method'     => $method,
                    'updated_at' => $now,
                ]);
            }
            return redirect()->to('/kasir/walkin?step=confirm&order=' . urlencode($orderId));
        }

        if ($action === 'confirm_walkin_paid') {
            $res = ArenaService::confirmOrderPayment($orderId, 'Lunas', (int) $user['db_id'], true);
            if (! $res['ok']) {
                return redirect()->to('/kasir/walkin?step=method&order=' . urlencode($orderId))
                    ->with('error', $res['error']);
            }
            return redirect()->to('/kasir/walkin?step=paid&order=' . urlencode($orderId))
                ->with('success', 'Pembayaran Walk-In berhasil dicatat.');
        }

        if ($action === 'confirm_walkin_failed') {
            ArenaService::confirmOrderPayment($orderId, 'Gagal', (int) $user['db_id'], false);
            return redirect()->to('/kasir/walkin?step=method&order=' . urlencode($orderId))
                ->with('error', 'Pembayaran gagal. Kuota/stok dilepaskan sementara; pilih metode lain untuk mencoba ulang.');
        }

        return redirect()->to('/kasir/walkin')->with('error', 'Aksi walk-in tidak valid.');
    }

    public function printTicket(string $ticketCode)
    {
        $ticket = ArenaRepository::getTicketByCode($ticketCode);
        if (! $ticket || $ticket['payment_status'] !== 'Lunas' || $ticket['order_status'] !== 'Lunas') {
            return redirect()->to('/kasir/pembayaran')->with('error', 'Tiket tidak valid atau belum lunas.');
        }

        return view('tickets/print', [
            'title'   => 'Cetak Tiket ' . $ticket['ticket_code'],
            'ticket'  => $ticket,
            'qrSvg'   => QrCodeService::svgDataUri($ticket['qr_token'], 7),
            'backUrl' => '/kasir/pembayaran?order=' . urlencode($ticket['order_code']),
        ]);
    }

    public function qrImage(string $ticketCode)
    {
        $ticket = ArenaRepository::getTicketByCode($ticketCode);
        if (! $ticket || $ticket['payment_status'] !== 'Lunas') {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        return $this->response
            ->setHeader('Content-Type', 'image/png')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody(QrCodeService::pngBinary($ticket['qr_token'], 8));
    }
}

