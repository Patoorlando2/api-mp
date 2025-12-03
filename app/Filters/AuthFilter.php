<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     * By default it should not return anything during
     * normal execution. However, when an abnormal state
     * is found, it should return an instance of
     * CodeIgniter\HTTP\Response. If it does, script
     * execution will end and that Response will be
     * sent back to the client, allowing for error pages,
     * redirects, etc.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return RequestInterface|ResponseInterface|string|void
     */
    public function before(RequestInterface $request, $arguments = null){

        
        $token = $request->getHeaderLine('token');

        if (!$token) {
            return service('response')
                ->setJSON(['error' => 'Token faltante'])
                ->setStatusCode(400);
        }

        // Determinar DB según empresa → DB dinámica
        $empresaService = service('empresaService', 'DICCIONARIO');
        $empresa = $empresaService->findByToken($token);

        if (!$empresa) {
            return service('response')
                ->setJSON(['error' => 'Token inválido'])
                ->setStatusCode(401);
        }

        $context = service('requestContext'); // singleton
        $context->set('token_mp', $empresa['token_mp']);
        $context->set('empresa', $empresa['empresa']);
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return ResponseInterface|void
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
