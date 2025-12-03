<?php 

namespace App\Repositories;
use App\Models\TurnosModel;
use Config\Database;

class EmpresaRepository {

    protected TurnosModel $TurnosModel; 

    protected $db;

    public function __construct(TurnosModel $TurnosModel){
        $this->TurnosModel = $TurnosModel;
        $this->db = Database::connect();
    }
}

?>