<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Manajemen Konten Homepage</title>

  <link rel="stylesheet" href="<?= base_url('css/Mitra/manajemenKonten.css') ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" />
</head>
<body>

  <div class="top-controls">
    <a href="<?= base_url('Mitra/viewHomepageManajemen') ?>" class="btn-kembali">🔙 Kembali</a>
  </div>

  <h2>Manajemen Banner & Poster</h2>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="msg success"><?= session()->getFlashdata('success') ?></div>
  <?php elseif (session()->getFlashdata('error')): ?>
    <div class="msg error"><?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <div class="promo-container">

    <!-- Banner Block -->
    <div class="banner-block">
      <?php $banner = ['label' => 'Banner (2.5:1)', 'tipe' => 'banner']; ?>
      <div class="promo-block">
        <h3><?= esc($banner['label']) ?></h3>
        <img src="<?= base_url('images/homepage/' . $banner['tipe'] . '.png') ?>" alt="<?= esc($banner['label']) ?>">
        <form action="<?= site_url('Mitra/controllerManajemenKonten/upload') ?>" method="post" enctype="multipart/form-data">
          <input type="hidden" name="tipe" value="<?= esc($banner['tipe']) ?>">
          <input type="file" name="gambar" accept="image/*" required id="input-<?= esc($banner['tipe']) ?>" class="input-file">
          <label for="input-<?= esc($banner['tipe']) ?>" class="btn-upload-file">📁 Upload Gambar</label>
          <button type="submit">Simpan Perubahan</button>
        </form>
      </div>
    </div>

    <!-- Poster Grid -->
    <div class="poster-grid">
      <?php
        $posters = [
          ['label' => 'Poster 1 (3:4)', 'tipe' => 'poster 1'],
          ['label' => 'Poster 2 (3:4)', 'tipe' => 'poster 2'],
        ];
      ?>
      <?php foreach ($posters as $item): ?>
        <div class="promo-block">
          <h3><?= esc($item['label']) ?></h3>
          <img src="<?= base_url('images/homepage/' . $item['tipe'] . '.png') ?>" alt="<?= esc($item['label']) ?>">
          <form action="<?= site_url('Mitra/controllerManajemenKonten/upload') ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="tipe" value="<?= esc($item['tipe']) ?>">
            <input type="file" name="gambar" accept="image/*" required id="input-<?= esc($item['tipe']) ?>" class="input-file">
            <label for="input-<?= esc($item['tipe']) ?>" class="btn-upload-file">📁 Upload Gambar</label>
            <button type="submit">Simpan Perubahan</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
  <script>
    document.querySelectorAll('input[type="file"]').forEach((input) => {
      input.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function () {
          const tipe = e.target.closest('form').querySelector('input[name="tipe"]').value;
          const aspect = tipe === 'banner' ? 2.5 : 3 / 4;

          const modal = document.createElement('div');
          modal.className = 'crop-modal';
          modal.innerHTML = `
            <div class="crop-box">
              <h3>Crop Gambar</h3>
              <img id="crop-image" src="">
              <br><br>
              <button type="button" id="crop-btn">Crop & Upload</button>
              <button type="button" onclick="document.body.removeChild(this.closest('.crop-modal'))">Batal</button>
            </div>
          `;
          document.body.appendChild(modal);

          const cropImage = modal.querySelector('#crop-image');
          cropImage.src = reader.result;

          cropImage.onload = () => {
            const cropper = new Cropper(cropImage, {
              aspectRatio: aspect,
              viewMode: 1
            });

            modal.querySelector('#crop-btn').addEventListener('click', function () {
              cropper.getCroppedCanvas().toBlob((blob) => {
                const form = e.target.closest('form');
                const formData = new FormData(form);
                formData.set('gambar', blob, file.name);

                fetch(form.action, {
                  method: 'POST',
                  body: formData
                })
                .then(res => res.text())
                .then(() => {
                  document.body.removeChild(modal);
                  location.reload();
                })
                .catch(err => {
                  alert('Gagal upload gambar');
                  console.error(err);
                });
              }, 'image/png');
            });
          };
        };
        reader.readAsDataURL(file);
      });
    });
  </script>
</body>
</html>