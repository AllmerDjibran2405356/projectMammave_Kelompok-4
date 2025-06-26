<?php
namespace App\Controllers\Mitra;

use App\Controllers\BaseController;

class controllerManajemenKonten extends BaseController
{
    public function viewManajemenKonten()
    {
        return view('Mitra/viewManajemenKonten');
    }

    public function upload()
    {
        $file = $this->request->getFile('gambar');
        $tipe = $this->request->getPost('tipe');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'File tidak valid');
        }

        $allowedTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            return redirect()->back()->with('error', 'File harus berupa gambar (PNG, JPG, JPEG, WEBP, GIF)');
        }

        [$w, $h] = getimagesize($file->getTempName());
        $ratio = round($w / $h, 2);

        if ($tipe === 'banner') {
            if (abs($ratio - 2.5) > 0.05) {
                return redirect()->back()->with('error', 'Banner harus memiliki rasio 2.5:1 (contoh: 1250x500)');
            }
            $maxWidth = 1200;
            $newHeight = intval($maxWidth / 2.5);
            $target = FCPATH . 'images/homepage/banner.png';

        } elseif (in_array($tipe, ['poster 1', 'poster 2'])) {
            if (abs($ratio - 0.75) > 0.05) {
                return redirect()->back()->with('error', 'Poster harus memiliki rasio 3:4 (contoh: 900x1200)');
            }
            $maxWidth = 900;
            $newHeight = intval($maxWidth / 0.75);
            $target = FCPATH . 'images/homepage/' . $tipe . '.png';

        } else {
            return redirect()->back()->with('error', 'Tipe gambar tidak dikenali');
        }

        \Config\Services::image()
            ->withFile($file)
            ->resize($maxWidth, $newHeight, true, 'height')
            ->crop($maxWidth, $newHeight)
            ->save($target, true);

        return redirect()->to('/Mitra/controllerManajemenKonten')->with('success', 'Gambar berhasil diperbarui');
    }
}
