<?php

namespace App\Controllers\Mitra;

use App\Controllers\BaseController;

class controllerManajemenOrder extends BaseController
{
    public function viewManajemenOrder()
    {
        if (!session()->get('isLoggedInAdmin')) {
            return redirect()->to('Mitra/controllerLoginAdmin')->with('error', 'Harap login terlebih dahulu');
        }

        $db = \Config\Database::connect();

        $orderList = $db->table('orders')
            ->select('orders.*, order_status.Status AS Order_Status, akun_pelanggan.Nama_Depan, akun_pelanggan.Alamat')
            ->join('order_status', 'order_status.ID_Order = orders.ID_Order')
            ->join('akun_pelanggan', 'akun_pelanggan.ID_User = orders.ID_User')
            ->orderBy('orders.Waktu_Order', 'DESC')
            ->get()
            ->getResultArray();

        $orderDiproses = [];
        $orderSelesai = [];

        foreach ($orderList as $order) {
            if ($order['Order_Status'] === 'Selesai' || $order['Order_Status'] === 'Dibatalkan') {
                $orderSelesai[] = $order;
            } else {
                $orderDiproses[] = $order;
            }
        }

        return view('Mitra/viewManajemenOrder', [
            'orderDiproses' => $orderDiproses,
            'orderSelesai'  => $orderSelesai,
            'isi_order'     => [],
        ]);
    }

    public function orderContent()
    {
        $id_order = $this->request->getPost('ID_Order');

        $db = \Config\Database::connect();

        $isi_order = $db->table('orders_history oh')
                        ->select('ap.Nama_Depan, oh.Waktu_Order, ohi.Nama_Menu, ohi.Quantity')
                        ->join('akun_pelanggan ap', 'oh.ID_User = ap.ID_User')
                        ->join('order_history_items ohi', 'oh.ID_Order_History = ohi.ID_Order_History')
                        ->where('oh.ID_Order', $id_order)
                        ->get()
                        ->getResult();

        $orderList = $db->table('orders')
            ->select('orders.*, order_status.Status AS Order_Status, akun_pelanggan.Nama_Depan, akun_pelanggan.Alamat')
            ->join('order_status', 'order_status.ID_Order = orders.ID_Order')
            ->join('akun_pelanggan', 'akun_pelanggan.ID_User = orders.ID_User')
            ->orderBy('orders.Waktu_Order', 'DESC')
            ->get()
            ->getResultArray();

        $orderDiproses = [];
        $orderSelesai = [];

        foreach ($orderList as $order) {
            if ($order['Order_Status'] === 'Selesai' || $order['Order_Status'] === 'Dibatalkan') {
                $orderSelesai[] = $order;
            } else {
                $orderDiproses[] = $order;
            }
        }

        return view('Mitra/viewManajemenOrder', [
            'isi_order'         => $isi_order,
            'orderDiproses'     => $orderDiproses,
            'orderSelesai'      => $orderSelesai,
            'show_order_content'=> true,
        ]);
    }

    public function updateStatus()
    {
        $id_order   = $this->request->getPost('ID_Order');
        $new_status = $this->request->getPost('Order_Status');
        $nama_depan = $this->request->getPost('Nama_Depan');

        $db = \Config\Database::connect();

        if ($new_status && $id_order) {
            // ✅ Update status di order_status
            $db->table('order_status')
                ->where('ID_Order', $id_order)
                ->update([
                    'Status'        => $new_status,
                    'Waktu_Status'  => date('Y-m-d H:i:s')
                ]);

            // ✅ Update status di orders_history berdasarkan ID_Order
            $db->table('orders_history')
                ->where('ID_Order', $id_order) // pastikan kolom ini sudah ditambahkan
                ->update([
                    'Status' => $new_status
                ]);

            return redirect()->to(base_url('Mitra/controllerManajemenOrder'))->with('success', 'Status berhasil diperbarui');
        }

        // Jika gagal update, tetap tampilkan ulang halaman
        $orderList = $db->table('orders')
            ->select('orders.*, order_status.Status AS Order_Status, akun_pelanggan.Nama_Depan, akun_pelanggan.Alamat')
            ->join('order_status', 'order_status.ID_Order = orders.ID_Order')
            ->join('akun_pelanggan', 'akun_pelanggan.ID_User = orders.ID_User')
            ->orderBy('orders.Waktu_Order', 'DESC')
            ->get()
            ->getResultArray();

        $orderDiproses = [];
        $orderSelesai  = [];

        foreach ($orderList as $order) {
            if ($order['Order_Status'] === 'Selesai' || $order['Order_Status'] === 'Dibatalkan') {
                $orderSelesai[] = $order;
            } else {
                $orderDiproses[] = $order;
            }
        }

        return view('Mitra/viewManajemenOrder', [
            'orderDiproses'       => $orderDiproses,
            'orderSelesai'        => $orderSelesai,
            'isi_order'           => [],
            'selected_order'      => $id_order,
            'selected_nama'       => $nama_depan,
            'show_update_status'  => true,
        ]);
    }
}
