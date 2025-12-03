<?php

namespace App\Controllers;

use App\Models\Turnos;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\RESTful\ResourceController;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Payment\PaymentRefundClient;
use MercadoPago\MercadoPagoConfig; // Necesaria para configurar el Access Token
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use Throwable;

/**
 * @property IncomingRequest $request El objeto de solicitud HTTP entrante.
 */

class APIController extends ResourceController
{
    public function __construct(){

        // $access_token = "APP_USR-3059343030223831-112708-bcc835303de8d2e42e7d0d9ec6c700ee-3019382705";]
    }

    /*METODO: SOLICITAR PAGO
    - Validamos si existe el id_turno enviado
        - Si existe (Es que ya me solicitaron el turno anteriormente), 
            - busco en la base de datos el link de mercado pago. 
            - y devolvemos status -1 con error que ya existe. (return)
        - Si no existe (Nunca me solicitaron el turno), invocamos a mercado pago para que nos devuelva el link. Devolviendolo status 0.

        REQUEST ACTUAL:
        {
            "id_turno":1,
            "nombre":"pepe",
            "DNI":"12313212",
            "mail":"pp@pp.com",
            "telefono":"11112222",
            "importe":"1",
            "concepto":"concepto"
        }

        RESPONSE ACTUAL:
        {
            "linkPago":"https:\/\/sandbox.mercadopago.com.ar\/checkout\/v1\/redirect?pref_id=119776804-5c21aba8-c7f2-44b3-8620-c2675ce7b0f8",
            "status":-1,
            "status_message":"Error procesando. id_turno 1 ya existente. link de pago: https:\/\/sandbox.mercadopago.com.ar\/checkout\/v1\/redirect?pref_id=119776804-5c21aba8-c7f2-44b3-8620-c2675ce7b0f8"
        }
        Campo status=0, generacion exitosa, distinto de 0 error - detalle en status_message
    */

    private function generarLinkMercadoPago($importe, $concepto, $nombre, $dni, $mail, $id_turno){
        try{
            //Inicializar el Cliente ---
            $client = new PreferenceClient();

            //Crear el Array de Solicitud (Request Data) ---
            $request = [
                "back_urls" => [
                    "success" => "https://tudominio.com/api/pago/exitoso",
                    "failure" => "https://tudominio.com/api/pago/fallido",
                    "pending" => "https://tudominio.com/api/pago/pendiente"
                ],
                "auto_return" => "approved", // Retorno automático si es aprobado
                
                // NOTIFICACIÓN (IPN)
                "notification_url" => "https://tudominio.com/api/pago/notificacion", // web hook
                
                // Referencia externa es el id_turno . Lo vamos a estar utilizando para mapear el turno a lo largo
                // de toda la api. 
                "external_reference" => (string)$id_turno,
                // DATOS DEL PAGADOR
                "payer" => [
                    "name" => $nombre,
                    "email" => $mail,
                    "identification" => [
                        "type" => "DNI",
                        "number" => $dni
                    ]
                ],

                // ÍTEMS
                "items" => [
                    [
                        "title" => $concepto,
                        "unit_price" => (float) $importe, 
                        "quantity" => 1,
                    ]
                ],
            ];
            // Crear la Preferencia usando el Cliente
            // El cliente toma el array y lo convierte en la preferencia
            $preference = $client->create($request); 

            // 4. Devolver el link de pago
            return $preference->init_point;

        } catch (MPApiException $e) {
            // Loggear errores de la API
            log_message('error', 'Error de API de MP: ' . $e->getMessage() . ' - Content: ' . $e->getApiResponse()->getContent());
            return null;
        } catch (\Throwable $th) {
            // Loggear otros errores
            log_message('error', 'Error general al generar la preferencia de MP: ' . $th->getMessage());
            return null;
        }
    }

    public function solicitarPago() {

        $turnosModel = new Turnos();

        // 1. Obtención de los datos del POST
        $id_turno = $this->request->getPost('id_turno');
        $nombre = $this->request->getPost('nombre') ?? "";
        $dni = $this->request->getPost('dni') ?? "";
        $mail =$this->request->getPost('mail') ?? "";
        $telefono = $this->request->getPost('telefono') ?? "";
        $importe =$this->request->getPost('importe') ?? 0.0; 
        $concepto = $this->request->getPost('concepto') ?? "";

        $prueba = $this->request->getPost();

        $response = [
            "linkPago" => null,
            "status" => 0, 
            "status_message" => ""
        ];
        
        // Validación básica
        if (empty($id_turno) || $importe <= 0 || empty($mail)) {
            return $this->failValidationErrors("Faltan datos obligatorios (id_turno, importe, mail).", 404);
        }

        try {
            //Verificar si el turno ya existe en la DB
            $row = $turnosModel->where('id_turno', $id_turno)->first();
            if ($row) {
                // El id_turno existe, devolvemos el link guardado con status -1
                $linkExistente = $row->linkPago;

                $response["linkPago"] = $linkExistente;
                $response["status"] = -1;
                $response["status_message"] = "Error procesando. id_turno " . $id_turno . " ya existente. link de pago: " . $linkExistente;

                return $this->respond($response, 200); 
            } 
            
            // 3. GENERAR LINK EN MERCADO PAGO (si el turno no existe)
            $linkGenerado = $this->generarLinkMercadoPago(
                $importe, 
                $concepto, 
                $nombre, 
                $dni, 
                $mail, 
                $id_turno
            );

            if (empty($linkGenerado)) {
                $response["status"] = -3;
                $response["status_message"] = "Error al comunicarse con Mercado Pago o generar el link de pago.";
                return $this->respond($response, 503);
            }

            // 4. INSERTAR NUEVO REGISTRO EN LA BASE DE DATOS
            $data = [
                // 'id_turno' => $id_turno,
                'fecha_generacion' => date('Y-m-d H:i:s'),
                'nombre' => $nombre,
                'DNI' => $dni,
                'mail' => $mail,
                'telefono' => $telefono,
                'importe' => $importe,
                'concepto' => $concepto,
                'linkPago' => $linkGenerado,
                'estado' => 'solicitado' // Estado inicial
            ];
            
            // Usamos $this->db, inicializado en el constructor
            $turnosModel->insert($data); 

            // 5. RESPUESTA EXITOSA (Status 0)
            $response["linkPago"] = $linkGenerado;
            $response["status"] = 0;
            $response["status_message"] = "Link de pago generado con éxito para el id_turno " . $id_turno;

            return $this->respond($response, 200);

        } catch (\Throwable $th) {
            // MANEJO DE EXCEPCIONES/ERRORES
            log_message('error', 'Error fatal en solicitud de pago: ' . $th->getMessage() . ' en línea ' . $th->getLine());
            $response["status"] = -4;
            $response["status_message"] = "Error interno del servidor: " . $th->getMessage();
            return $this->respond($response, 500); 
        }
    }
       
    

    /*
    EJECUTAMOS LA API DE INTEGRANDO: EL PACIENTE PAGO O NO EL TURNO (socket o tarea programada)
    - recorrer todos los turnos en la BD que no se hayan pagado
        - Preguntamos a mercado pago si se realizo el pago del link generado (CURL). 
            - Si MP devuelve que pago
                - Insertamos en las tablas de tesoreria de tango.
                - Marcamos en una tabla propia que pago para no volver a revisar este turno.
                - Invocamos a la API integrando para indicarle que el id_turno ya se pago (CURL).
    */
    public function verificarPagos(){

        helper('curl');

        $turnosModel = new Turnos();

        // 1) Traemos SOLO los turnos pendientes de pago
        $turnos = $turnosModel
            ->whereIn('estado', ['solicitado'])
            ->findAll();

        if (empty($turnos)) {
            return $this->respond([
                "status" => 0,
                "message" => "No hay turnos pendientes de verificación."
            ]);
        }

        $resultados = [];

        foreach ($turnos as $turno) {

            $preferenceId = $this->extraerPreferenceId($turno['linkPago']);

            if (!$preferenceId) {
                $resultados[] = [
                    "id_turno" => $turno['id_turno'],
                    "resultado" => "No se pudo extraer preference_id del linkPago"
                ];
                continue;
            }

            $paymentId = $respuestaMP['payment_id'] ?? null;

            // 2) Consultamos a Mercado Pago si se pagó
            $respuestaMP = $this->consultarMP($preferenceId);

            if ($respuestaMP['status'] !== 'approved') {
                // No pagado aún
                $resultados[] = [
                    "id_turno" => $turno['id_turno'],
                    "resultado" => "Aún no pagado"
                ];
                continue;
            }

            //Inserción tesorería de TANGO
            $this->registrarEnTesoreria($turno);

            //Actualizar el estado en nuestra tabla
            $turnosModel->update($turno['id_turno'], [
                "estado" => "pagado",
                "payment_id" => $paymentId
            ]);
            // Se le envía el dato del id_turno
            $this->avisarIntegrando($turno['id_turno']);

            $resultados[] = [
                "id_turno" => $turno['id_turno'],
                "resultado" => "Pago confirmado y registrado"
            ];
        }

        return $this->respond([
            "status" => 1,
            "procesados" => $resultados
        ]);
    }

    private function registrarEnTesoreria($turno){
       // Ahora vemos el tema tesoreria tango
        return true;
    }

    private function avisarIntegrando($id_turno){
        
        $url = "https://integrando/api/turnoPagado";

        $payload = json_encode([
            "id_turno" => $id_turno
        ]);

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
            CURLOPT_RETURNTRANSFER => true
        ]);

        $respuesta = curl_exec($curl);
        curl_close($curl);

        return $respuesta;
    }


    // URL: https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=TEST-12345
    // DEVUELVE: TEST-12345
    private function extraerPreferenceId($link){
        if (preg_match('/pref_id=([^&]+)/', $link, $match)) {
            return $match[1];
        }
        return null;
    }

    private function consultarMP($preferenceId) {
        
        $url = "https://api.mercadopago.com/checkout/preferences/" . $preferenceId;

        $headers = [
            "Authorization: Bearer " . getenv('ACCESS_TOKEN_MP'),
            "Content-Type: application/json"
        ];

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers
        ]);

        $response = curl_exec($curl);
        curl_close($curl);

        if (!$response) {
            return null;
        }

        $data = json_decode($response, true);

        // Buscar payment_id dentro de payments o payment_ids
        $paymentId = null;

        if (!empty($data['payments'][0]['id'])) {
            $paymentId = $data['payments'][0]['id'];
        } 
        elseif (!empty($data['payment_ids'][0])) {
            $paymentId = $data['payment_ids'][0];
        }

        return [
            "status" => $data['payments'][0]['status'] ?? "pending",
            "payment_id" => $paymentId
        ];
    }

    /*METODO: FACTURAR PAGO (EL PACIENTE NO ASISTIO AL TURNO)
    - Validamos si existe el id_turno enviado
        - Si no existe, rechazarlo 
        - Si existe, generamos en tango gestion un pedido para que luego lo facture administracion
    
    REQUEST ACTUAL:
    {
        "id_pago": 1234
    }

    RESPONSE ACTUAL:
    {
        "comprobanteGenerado": "B0000100000096",
        "status": 0,
        "status_message": "Comprobante FACB0000100000096 ingresado"
    }

    */
    public function facturarPago_post(){        
        $id_pago = $this->request->getPost('id_pago') ?? "";

        $this->respond([
            "comprobanteGenerado" => "0000000000008",
            "status" => 0,
            "status_message" => "Debe ingresar el token y tecnico."
        ], 200);
    }

    /*METODO: REVERTIR PAGO (EL PACIENTE ASISTIIO AL TURNO)
    - Validamos si existe el id_turno enviado
        - Si no existe, rechazarlo 
        - Si existe, 
            - devolvemos la plata en mercado pago (CURL)
            - aunque de error MP, generamos en tango gestion una reversion de tesoreria.

    REQUEST ACTUAL:
    {
        "id_pago": 1234
    }
        
    RESPONSE ACTUAL:
    {
        "comprobanteGenerado":" 0000000000008",
        "status":0,
        "status_message":"Comprobante REV 0000000000008 ingresado. "
    }    

    RESPONSE CON ERROR EN MERCADO PAGO:
    {
        "comprobanteGenerado":" 0000000000010",
        "status":0,
        "status_message":"Comprobante REV 0000000000010 ingresado. Error revirtiendo pago en MP. Error enviando solicitud de reembolso. {\r\n \"message\": \"Payment not found\",\r\n \"error\": \"not_found\",\r\n \"status\": 404,\r\n \"cause\": [\r\n {\r\n \"code\": 2000,\r\n \"description\": \"Payment not found\",\r\n \"data\": \"21-01-2025T12:55:24UTC;63f53003-58f3-4b64-a3d8-3db13657f6fc\"\r\n }\r\n ]\r\n}"
    }
    */
    // public function revertirPago_post(){
    //     $id_turno = $this->request->getPost('id_pago') ?? "";



    //     $this->respond([
    //         "comprobanteGenerado" => "0000000000008",
    //         "status" => 0,
    //         "status_message" => "Comprobante REV 0000000000008 ingresado. "
    //     ], 200);
    // }

    public function revertirPago(){

        try {

            $turnos = new Turnos();

            $id_turno   = $this->request->getPost('id_turno');
            $id_payment = $this->request->getPost('id_payment');   // este es el payment_id de MP

            if (!$id_turno || !$id_payment) {
                return $this->response->setJSON([
                    "status" => 1,
                    "status_message" => "Datos incompletos."
                ]);
            }

           //Validar turno
            $turno = $turnos->where('id_turno', $id_turno)
                            ->get()
                            ->getRowArray();
            

            if (!$turno) {
                return $this->response->setJSON([
                    "status" => 1,
                    "status_message" => "El turno no existe."
                ]);
            }

            // Intentar reembolso en Mercado Pago - con sdk 
            $data = $this->refundSDK($id_payment);

            if ($data) {

                return $this->respond([
                    "status" => 0,
                    "status_message" => "Reembolso realizado correctamente.",
                    "data" => $data
                ]);

            } else {    
                return $this->respond([
                    "status" => 1,
                    "status_message" => "Error haciendo refund en Mercado Pago.",
                    "mp_error" => $data["error"]
                ]);
            }

        } catch (\Throwable $e) {

            log_message('error', 'Error en revertirPago(): ' . $e->getMessage());

            return $this->respond([
                "status" => -1,
                "status_message" => "Error interno del servidor.",
                "error" => $e->getMessage()
            ]);
        }
    }

    /** Este método es para el refund pero directamente con cURL */
    private function refundcURL($paymentId){

        $url = "https://api.mercadopago.com/v1/payments/{$paymentId}/refunds";

        $token = getenv("ACCESS_TOKEN_MP");

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Authorization: Bearer {$token}"
            ]
        ]);

        $response = curl_exec($curl);
        $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpcode === 201) {
            return [
                "success" => true,
                "data" => json_decode($response, true)
            ];
        }

        return [
            "success" => false,
            "error" => $response
        ];
    }

    /** Este método es CON el SDK para el refund*/
    private function refundSDK(int $paymentId): array {
    
        MercadoPagoConfig::setAccessToken(getenv("ACCESS_TOKEN_MP"));

        try {
           // Consulto el monto total porque lo necesito como segundo argumento de el método refund de MP
            $pagoCliente = new PaymentClient();
            $payment = $pagoCliente->get($paymentId);
            
            $montoTotal = $payment->transaction_amount; // monto total

            // 2. Realizar el reembolso total con el monto TOTAL obtenido
            $refundCliente = new PaymentRefundClient();
            $refund = $refundCliente->refund($paymentId, $montoTotal); 

            return [
                "success" => true,
                "data" => $refund
            ];

        } catch (\Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }


    /** Web Hook para que el servidor de Mercado pago me devuelva la actualización del estado del pago.
     * 
     * Me devuelve el cambio de estado (del estado que se encuentraba anteriormente a pagado)
     */

    public function notificationsPayments(){

         try {
            $turnos = new Turnos();

            // Recibir JSON del webhook
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);

            // Validar tipo
            if (!isset($data['type']) || $data['type'] !== 'payment') {
                http_response_code(200);
                return;
            }

            // ID enviado por Mercado Pago
            $payment_id = $data['data']['id'];

            // Configurar access token
            MercadoPagoConfig::setAccessToken(getenv('ACCESS_TOKEN_MP'));

            $mp = new PaymentClient();

            $payment = $mp->get($payment_id);
            // Verificar pago aprobado
            if ($payment->status === 'approved') {
                $turnos->where('id_payment', $payment_id)
                    ->update(['estado' => 'pagado']);
            }

            // SIEMPRE STATUS 200 porque reintenta
            http_response_code(200);
            return;

        } catch (\Throwable $e) {

            http_response_code(200);
            return;
        }
    }
}


