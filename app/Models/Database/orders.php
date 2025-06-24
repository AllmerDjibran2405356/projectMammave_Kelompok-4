<?php
namespace App\Models\Database;
use CodeIgniter\Model;

class orders extends Model{
    protected $table = 'orders';
    protected $primaryKey = 'ID_Order';
    protected $allowedFields = ['ID_Order', 'ID_User', 'Waktu_Order', 'Catatan'];
}
?>