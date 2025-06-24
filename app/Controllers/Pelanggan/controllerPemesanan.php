<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\Database\menu_list;
use App\Models\Database\menu_kategori;

class controllerPemesanan extends BaseController
{
    public function viewPemesanan()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/Pelanggan/controllerLoginAkunPelanggan')->with('error', 'Harap login terlebih dahulu');
        }

        $menuModel = new menu_list();
        $kategoriModel = new menu_kategori();

        $menu_all = $menuModel->select('menu_list.*, menu_kategori.Nama_Kategori')
            ->join('menu_kategori', 'menu_kategori.ID_Kategori = menu_list.ID_Kategori')
            ->orderBy('menu_kategori.Nama_Kategori', 'ASC')
            ->findAll();

        $menu_list = [];
        foreach ($menu_all as $menu) {
            $kategori = $menu['Nama_Kategori'];
            if (!isset($menu_list[$kategori])) {
                $menu_list[$kategori] = [];
            }
            $menu_list[$kategori][] = $menu;
        }

        $nama_menu_keranjang = [];
        foreach ($menu_list as $menus) {
            foreach ($menus as $menu) {
                $nama_menu_keranjang[$menu['ID_Menu']] = $menu['Nama_Menu'];
            }
        }

        $data = [
            'menu_list'           => $menu_list,
            'menu_kategori'       => $kategoriModel->findAll(),
            'keranjang'           => session()->get('keranjang') ?? [],
            'nama_menu_keranjang' => $nama_menu_keranjang
        ];

        return view('Pelanggan/viewPemesanan', $data);
    }

    public function tambahKeranjang()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/Pelanggan/controllerLoginAkunPelanggan')->with('error', 'Harap login terlebih dahulu');
        }

        $id_menu = $this->request->getPost('ID_Menu');
        $jumlah = (int) $this->request->getPost('jumlah');

        $keranjang = session()->get('keranjang') ?? [];

        if (isset($keranjang[$id_menu])) {
            $keranjang[$id_menu] += $jumlah;
        } else {
            $keranjang[$id_menu] = $jumlah;
        }

        session()->set('keranjang', $keranjang);
        return redirect()->back()->with('success', 'Berhasil ditambahkan ke keranjang.');
    }

    public function checkout()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/Pelanggan/controllerLoginAkunPelanggan')->with('error', 'Harap login terlebih dahulu');
        }

        $keranjang = session()->get('keranjang');
        if (!$keranjang || empty($keranjang)) {
            return redirect()->back()->with('error', 'Keranjang kosong.');
        }

        $db = \Config\Database::connect();
        $menuModel = new menu_list();

        $id_user      = session()->get('ID_User');
        $nama_depan   = session()->get('Nama_Depan');
        $nama_belakang = session()->get('Nama_Belakang');
        $alamat       = session()->get('Alamat');
        $catatanInput = trim($this->request->getPost('catatan')); // bisa kosong

        $waktu_order  = date('Y-m-d H:i:s');
        $pesan        = "Halo, saya {$nama_depan} {$nama_belakang} ingin memesan:\n";
        $total_harga  = 0;

        // ✅ Mulai transaksi
        $db->transStart();

        // 1. Insert ke orders
        $orderInsert = [
            'ID_User'     => $id_user,
            'Waktu_Order' => $waktu_order
        ];
        if (!empty($catatanInput)) {
            $orderInsert['Catatan'] = $catatanInput;
        }

        $db->table('orders')->insert($orderInsert);
        $id_order = $db->insertID();

        // 2. Insert ke order_items
        foreach ($keranjang as $id_menu => $jumlah) {
            $menu = $menuModel->find($id_menu);
            if (!$menu) continue;

            $harga = $menu['Harga'];
            $total = $harga * $jumlah;
            $total_harga += $total;

            $db->table('order_items')->insert([
                'ID_Order' => $id_order,
                'ID_Menu'  => $id_menu,
                'Quantity' => $jumlah
            ]);

            $pesan .= "- {$menu['Nama_Menu']} Jumlah: {$jumlah}\n";
        }

        // 3. Insert ke order_status
        $db->table('order_status')->insert([
            'ID_Order'     => $id_order,
            'Status'       => 'Diproses',
            'Waktu_Status' => date('Y-m-d H:i:s')
        ]);

        // 4. Insert ke orders_history
        $historyInsert = [
            'ID_User'           => $id_user,
            'Waktu_Order'       => $waktu_order,
            'Status'            => 'Diproses',
            'Total_Harga'       => $total_harga,
            'Alamat_Pengiriman' => $alamat,
            'ID_Order'          => $id_order
        ];
        if (!empty($catatanInput)) {
            $historyInsert['Catatan'] = $catatanInput;
        }

        $db->table('orders_history')->insert($historyInsert);
        $id_order_history = $db->insertID();

        // 5. Insert ke order_history_items
        foreach ($keranjang as $id_menu => $jumlah) {
            $menu = $menuModel->find($id_menu);
            if (!$menu) continue;

            $db->table('order_history_items')->insert([
                'ID_Order_History' => $id_order_history,
                'Nama_Menu'        => $menu['Nama_Menu'],
                'Harga_Satuan'     => $menu['Harga'],
                'Quantity'         => $jumlah,
                'Subtotal'         => $menu['Harga'] * $jumlah
            ]);
        }

        // ✅ Selesai transaksi
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan data.');
        }

        // 6. Bersihkan keranjang dari session
        session()->remove('keranjang');

        // 7. Siapkan link WhatsApp
        $pesan .= "Alamat:\n{$alamat}";
        if (!empty($catatanInput)) {
            $pesan .= "\nCatatan: {$catatanInput}";
        }

        $no_wa = "6281336172408";
        $linkWA = "https://wa.me/{$no_wa}?text=" . urlencode($pesan);
        session()->set('linkWA', $linkWA);

        return redirect()->to('/Pelanggan/controllerPemesanan/checkoutSuccess');
    }

    public function checkoutSuccess()
    {
        $linkWA = session()->get('linkWA');
        if (!$linkWA) {
            return redirect()->to('Pelanggan/beranda')->with('error', 'Tidak ada pesanan yang diproses');
        }

        return view('Pelanggan/viewCheckoutSuccess', ['linkWA' => $linkWA]);
    }

    public function kurangiKeranjang()
    {
        $id_menu = $this->request->getPost('ID_Menu');
        $keranjang = session()->get('keranjang') ?? [];

        if (isset($keranjang[$id_menu])) {
            $keranjang[$id_menu]--;
            if ($keranjang[$id_menu] <= 0) {
                unset($keranjang[$id_menu]);
            }
        }

        session()->set('keranjang', $keranjang);
        return redirect()->back();
    }
}
