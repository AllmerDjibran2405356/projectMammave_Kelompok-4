<?php
namespace App\Models\Database;
use CodeIgniter\Model;

class order_status extends Model{
    protected $table = 'order_status';
    protected $primaryKey = 'ID_Status';
    protected $allowedFields = ['ID_Status', 'ID_Order', 'Status', 'Waktu_Status'];
}
?>