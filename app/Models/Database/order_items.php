<?php
namespace App\Models\Database;
use CodeIgniter\Model;

class order_status extends Model{
    protected $table = 'order_items';
    protected $primaryKey = 'ID_Status';
    protected $allowedFields = ['ID_Item', 'ID_Order', 'ID_Menu', 'Quantity'];
}
?>