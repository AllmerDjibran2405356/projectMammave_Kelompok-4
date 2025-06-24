<?php
namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\Database\orders_history;
use App\Models\Database\order_history_items;

class controllerRiwayatOrder extends BaseController
{
    public function viewRiwayatOrder()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/Pelanggan/controllerLoginAkunPelanggan')
                ->with('error', 'Harap login terlebih dahulu');
        }

        $session = session();
        $id_user = $session->get('ID_User');

        $ordersModel = new orders_history();

        // Ambil semua riwayat order berdasarkan user
        $riwayatPemesanan = $ordersModel
            ->where('ID_User', $id_user)
            ->orderBy('Waktu_Order', 'DESC')
            ->findAll();

        $orderDiproses = [];
        $orderSelesai = [];

        foreach ($riwayatPemesanan as $order) {
            if ($order['status'] === 'Selesai' || $order['status'] === 'Dibatalkan') {
                $orderSelesai[] = $order;
            } else {
                $orderDiproses[] = $order;
            }
        }

        $data = [
            'orderDiproses' => $orderDiproses,
            'orderSelesai'  => $orderSelesai,
        ];

        return view('Pelanggan/viewRiwayatPemesanan', $data);
    }

    // AJAX handler untuk ambil isi menu pada order history
    public function ajaxIsiOrder()
    {
        if (!$this->request->isAJAX()) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['error' => 'Permintaan tidak valid']);
        }

        $id_order_history = $this->request->getGet('ID_Order_History');

        if (!$id_order_history) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['error' => 'ID_Order_History wajib diisi']);
        }

        $itemsModel = new order_history_items();

        $isi_order = $itemsModel
            ->select('Nama_Menu, Quantity, Harga_Satuan, Subtotal')
            ->where('ID_Order_History', $id_order_history)
            ->findAll();

        return $this->response->setJSON($isi_order);
    }
}