<?php

namespace App\Controllers;

use App\Libraries\ArenaRepository;
use App\Services\ArenaService;

class RinkOperator extends BaseController
{
    public function validasi()
    {
        return view('rink_operator/validasi', [
            'title'            => 'Validasi E-Ticket - Rink Operator',
            'activeTab'        => 'validasi',
            'tickets'          => ArenaRepository::getPaidTickets(),
            'validationResult' => session()->getFlashdata('validation_result'),
        ]);
    }

    public function processValidasi()
    {
        $user       = session('current_user');
        $ticketCode = (string) $this->request->getPost('ticket_code');

        $result = ArenaService::validateTicket($ticketCode, (int) $user['db_id']);

        return redirect()->to('/rink-operator/validasi')->with('validation_result', $result);
    }

    public function sepatu()
    {
        $inventory       = ArenaRepository::getInventory();
        $mode            = (string) ($this->request->getGet('mode') ?: 'pinjam');
        $prefillCustomer = (string) ($this->request->getGet('customer') ?: '');
        $prefillSize     = (string) ($this->request->getGet('size') ?: '');
        $prefillTicket   = (string) ($this->request->getGet('ticket') ?: '');

        return view('rink_operator/sepatu', [
            'title'           => 'Peminjaman & Pengembalian Sepatu - Rink Operator',
            'activeTab'       => 'sepatu',
            'mode'            => $mode,
            'shoes'           => $inventory['shoes'],
            'paidTickets'     => ArenaRepository::getPaidTickets(),
            'activeRentals'   => ArenaRepository::getShoeRentals('Sedang Dipinjam'),
            'rentals'         => ArenaRepository::getShoeRentals(),
            'prefillCustomer' => $prefillCustomer,
            'prefillSize'     => $prefillSize,
            'prefillTicket'   => $prefillTicket,
        ]);
    }

    public function processSepatu()
    {
        $user     = session('current_user');
        $activity = (string) $this->request->getPost('activity');

        if (! in_array($activity, ['Peminjaman', 'Pengembalian'], true)) {
            return redirect()->to('/rink-operator/sepatu')->with('error', 'Jenis aktivitas tidak valid.');
        }

        if ($activity === 'Pengembalian') {
            $rentalCode = (string) $this->request->getPost('rental_code');
            $res        = ArenaService::returnShoe($rentalCode, (int) $user['db_id']);
            if (! $res['ok']) {
                return redirect()->to('/rink-operator/sepatu?mode=kembali')->with('error', $res['error']);
            }
            return redirect()->to('/rink-operator/sepatu?mode=kembali')
                ->with('success', 'Pengembalian sepatu ' . $res['rental_code'] . ' (Ukuran ' . $res['size'] . ') berhasil disimpan.');
        }

        $customerInfo = trim((string) $this->request->getPost('customer_info'));
        $shoeSize     = trim((string) $this->request->getPost('shoe_size'));
        $shoeCode     = trim((string) $this->request->getPost('shoe_code'));
        $ticketCode   = trim((string) $this->request->getPost('ticket_code'));

        if ($customerInfo === '' || $shoeSize === '') {
            return redirect()->to('/rink-operator/sepatu?mode=pinjam')
                ->with('error', 'Informasi Customer dan ukuran sepatu wajib diisi.');
        }

        $res = ArenaService::borrowShoe($customerInfo, $shoeSize, $shoeCode, $ticketCode !== '' ? $ticketCode : null, (int) $user['db_id']);
        if (! $res['ok']) {
            return redirect()->to('/rink-operator/sepatu?mode=pinjam')->with('error', $res['error']);
        }

        return redirect()->to('/rink-operator/sepatu?mode=pinjam')
            ->with('success', 'Peminjaman sepatu ' . $res['rental_code'] . ' (Ukuran ' . $shoeSize . ') berhasil disimpan.');
    }
}
