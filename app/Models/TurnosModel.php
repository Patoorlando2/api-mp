<?php

namespace App\Models;

use CodeIgniter\Model;

class TurnosModel extends Model
{
    protected $dbname;

    public function __construct($db)
    {
        parent::__construct();
        $this->dbname = $db;
        $this->table = $db.'cpmg_turnos';
    }

    protected $table;
    protected $primaryKey       = 'id_turno';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'fecha_generacion', 
        'nombre',
        'DNI',
        'mail',
        'telefono',
        'importe', 
        'concepto', 
        'linkPago', 
        'estado',
        't_compPag',
        'n_compPag',
        't_compRev', // reversión
        'n_compRev',
        'talon_ped',
        'nro_pedido',
        'notificadoPago',
        'id_payment',
        'id_refund'
        ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'fecha_generacion';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];
    
}
