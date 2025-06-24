<?php
namespace App\Models\Database;
use CodeIgniter\Model;

class orders_history extends Model{
    protected $table = 'orders_history';
    protected $primaryKey = 'ID_Order_History';
    protected $allowedFields = ['ID_Order_History', 'ID_User', 'Waktu_Order', 'status', 'Total_Harga', 'Alamat_Pengiriman', 'Created_At'];
}
?>