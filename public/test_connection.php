<?php
/**
 * Connection Test Script
 * Run this in your browser to verify PAC credentials and SOAP connection
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/src/PacClient.php';

echo "<h1>Prueba de Conexión PAC</h1>";

try {
    echo "<h3>1. Cargando configuración...</h3>";
    echo "WSDL URL: " . PAC_WSDL_URL . "<br>";
    echo "Usuario: " . PAC_USERNAME . "<br>";
    echo "Namespace: " . PAC_NAMESPACE . "<br>";

    if (PAC_USERNAME === 'YOUR_USERNAME_HERE' || PAC_PASSWORD === 'YOUR_PASSWORD_HERE') {
        throw new Exception("<b>ERROR:</b> Todavía tienes los valores de ejemplo en tu archivo .env. Por favor, pon tus credenciales reales.");
    }

    echo "<h3>2. Inicializando Cliente SOAP...</h3>";
    $client = new PacClient();
    echo "✅ Cliente inicializado correctamente.<br>";

    echo "<h3>3. Probando búsqueda vacía (para verificar Auth)...</h3>";
    try {
        // Buscamos algo inexistente solo para ver si el PAC nos autentica
        $result = $client->searchByUUID('00000000-0000-0000-0000-000000000000');
        echo "✅ Conexión establecida con el PAC.<br>";
        echo "Respuesta: " . ($result['success'] ? "Encontrado" : "No encontrado (esperado)") . "<br>";

        if ($result['error']) {
            echo "Aviso del PAC: " . $result['error'] . "<br>";
        }
    }
    catch (Exception $e) {
        if (strpos($e->getMessage(), 'Forbidden') !== false || strpos($e->getMessage(), 'Unauthorized') !== false) {
            echo "❌ <b>ERROR DE AUTENTICACIÓN:</b> Las credenciales son incorrectas.<br>";
        }
        else {
            echo "❌ <b>ERROR SOAP:</b> " . $e->getMessage() . "<br>";
        }
    }

}
catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; border: 1px solid red; margin-top: 20px;'>";
    echo "❌ <b>ERROR:</b> " . $e->getMessage();
    echo "</div>";
}

echo "<hr><p><a href='index.php'>Volver a la página principal</a></p>";