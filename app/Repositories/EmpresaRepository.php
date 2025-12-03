<?php
namespace App\Repositories;

use App\Models\EmpresaModel;
use Config\Database;

class EmpresaRepository {

    protected EmpresaModel $empresaModel; 

    protected $db;
    

    public function __construct(EmpresaModel $empresaModel){
        $this->empresaModel = $empresaModel;
        $this->db = Database::connect();
    }

    public function findByToken($token){
        $result = $this->empresaModel->where('token', $token)->first();
        return $result;
    }

}


?>