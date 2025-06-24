<?php
namespace App\Models\Database;
use CodeIgniter\Model;

class order_history_items extends Model{
    protected $table = 'order_history_items';
    protected $primaryKey = 'ID_History_Item';
    protected $allowedFields = ['ID_History_Item', 'ID_Order_History', 'Nama_Menu', 'Harga_Satuan', 'Quantity', 'Subtotal'];
}
?>