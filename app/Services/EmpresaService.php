<?php

namespace App\Services;

use App\Repositories\EmpresaRepository;
use CodeIgniter\Config\BaseService;

class EmpresaService extends BaseService{
    protected $repo;

    public function __construct(EmpresaRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findByToken($token){

        return $this->repo->findByToken($token);
    }

}






?>