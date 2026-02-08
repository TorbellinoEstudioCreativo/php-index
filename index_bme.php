<?php

class LoginObject
{
    /** @var string soapusername */
    public $userName;
    /** @var string soapPassword */
    public $password;

    public $master_id;

    public function __construct($l, $p)
    {
        $this->userName = $l;
        $this->password = $p;
    }
}


try {
    $client = new SoapClient("https://cfdi360.com/webservice", array('trace' => true, 'exceptions' => true, 'cache_wsdl' => 0));
    $header = new LoginObject("USUARIO", "PASSWORD");

    $headerA = new SoapHeader('namespace', 'Auth', $header);
    $client->__setSoapHeaders(array($headerA));

    /**
     * TODO: Add a one line description of function downloadContent. What does it do?
     *
     * <p>Examples:
     * <code>TODO: Add example code here or remove this block </code>
     * </p>
     * @param $content (uuid, serie, folio, customerRFC, customerName) (serie, folio, customerRFC or customerName must be unique otherwise it will first record)
     * @param $type  1 = Invoice, 2 = Payroll, 3 = Retention
     */

    /*
     * Invoice
     */
    //UUID|#|SERIE|#|FOLIO|#|CUSTOMER_RFC|#|CUSTOMER_NAME|#|TOTAL|#|PROCEED_DATE|##|
    //$content = '0671B04F-7E57-11F0-B3AE-51E20C06986E|#||#||#||#||#||#||##|'; //live
    
    
    //$content = '|#|BXTEST|#|2222|#|XEXX010101000|#|BUSCALIBRE ECUADOR S.A.S|#|825.03|#|2025-04-23|##|'; //live
    
   
   // $content = '|#|BVTEST|#|655073|#|XAXX010101000|#|PUBLICO EN GENERAL|#|437.49|#|2025-04-29|##|';

    $soap = $client->downloadContent($content, 1);

    /*
     * Payroll
     */
    //UUID|#|SERIE|#|FOLIO|#|CUSTOMER_RFC|#|CUSTOMER_NAME|#|TOTAL|#|PROCEED_DATE|##|
    //$soap = $client->downloadContent($content, 2);


    /*
     * Retention
     */
    //UUID|#|SERIE|#|FOLIO|#|CUSTOMER_RFC|#|CUSTOMER_NAME|#|TOTAL|#|PROCEED_DATE|##|
    //$soap = $client->downloadContent($content, 3);

    echo $client->__getLastResponse();

} catch (SoapFaultException $e) {

    echo $e->getMessage();
    echo $client->__getLastRequest();
} catch (Exception $e) {
    echo $e->getMessage();

    echo $client->__getLastResponse();
}

