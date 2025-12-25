<?php

namespace Opencart\Catalog\Controller\Extension\Payment4\Payment;

use Exception;

/**
 * Class Payment4
 *
 * @package
 */
class Payment4 extends \Opencart\System\Engine\Controller
{
    /**
     * @return string
     */
    public function index(): string
    {
        $this->load->language('extension/payment_4/payment/payment_4');
        $data['text_connect'] = $this->language->get('text_connect');
        $data['text_loading'] = $this->language->get('text_loading');
        $data['text_wait']    = $this->language->get('text_wait');

        $data['button_confirm']  = $this->language->get('button_confirm');
        $data['active_language'] = $this->config->get('config_language');

        return $this->load->view('extension/payment_4/payment/payment_4', $data);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function confirm(): void
    {
        $this->load->language('extension/payment_4/payment/payment_4');

        $json = [];
        if ( ! isset($this->session->data['order_id'])) {
            $json['error'] = $this->language->get('error_order_id');
        } else {
            $order_id = $this->session->data['order_id'];
        }

        if ( ! isset($this->session->data['payment_method']) || $this->session->data['payment_method']['code'] != 'payment_4.payment_4') {
            $json['error'] = $this->language->get('error_payment_method');
        }
        if ( ! $json) {
            $this->load->model('checkout/order');
        }

        $order_info = $this->model_checkout_order->getOrder($order_id);
        $lang       = $this->request->post['active_language'];

        $Amount   = $order_info['total'];

        $Currency = $this->session->data['currency'];

        $Amount = $this->currency->format($Amount, $Currency, format: false);
        // $Amount = $this->currency->format($Amount, $Currency);

        // payment4 data
        $NewCurrency = $this->correctCurrency($Currency);
        if ($NewCurrency === "IRR") {
            $NewCurrency = 'IRT';
            $Amount   /= 10;
        }

        $ApiKey         = $this->config->get('payment_payment_4_pin');    //Required
        $Sandbox        = (bool)$this->config->get('payment_payment_4_sandbox'); // sandbox mode
        $Language       = $this->correctLanguage($lang);
        $CallbackURL    = $this->config->get('config_secure') ? HTTPS_SERVER : HTTP_SERVER;
        $CallbackParams = [
            'route'    => 'extension/payment_4/payment/payment_4.callback',
            'order_id' => $order_id,
            'currency' => $Currency,
            'language' => $lang,
        ];


        $headers = [
            "x-api-key: $ApiKey",
            "Content-Type: application/json",
        ];

        $parameters = [
            'amount'         => $Amount,
            'callbackUrl'    => $CallbackURL,
            'callbackParams' => $CallbackParams,
            'currency'       => $NewCurrency,
            "sandBox"        => $Sandbox,
            'language'       => $Language,

        ];


        $url = "https://service.payment4.com/api/v1/payment";
        $ch  = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($parameters));

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            $error         = curl_error($ch);
            $json['error'] = $error;
            die();
        }
        curl_close($ch);

        $responseData = json_decode($response, true);
        if ($httpcode == 201) {
            // Process the payment data
            $json['success'] = $responseData["paymentUrl"];

        } else {
            if ($responseData['errorCode']) {
                $errorCode = $responseData["errorCode"];
            } else {
                $errorCode = 'undefined';
            }
            $json['error'] = $errorCode . ' -  ' . $this->language->get("error_status_$errorCode");
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }


    public function callback()
    {

        $default_lang = 'language=' . $this->request->get['language'] ?? $this->config->get('language_code');

        $this->load->language('extension/payment_4/payment/payment_4');
        $this->document->setTitle($this->language->get('text_title'));

        $data['heading_title']   = $this->language->get('text_title');
        $data['text_results']    = $this->language->get('text_results');
        $data['button_continue'] = $this->language->get('button_continue');

        $data['results']       = "";
        $data['error_warning'] = "";
        $data['continue']      = "";

        $data['breadcrumbs']   = array();
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/home', $default_lang, true),
        );
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_title'),
            'href' => $this->url->link('checkout/checkout', $default_lang, true),
        );

        if (isset($this->request->get['order_id'])) {
            $my_order_id = $this->request->get['order_id'];
        } else {
            $my_order_id = 0;
        }
        if ($my_order_id > 0) {
            $order_id = $my_order_id;
        } else {
            if (isset($this->session->data['order_id'])) {
                $order_id = $this->session->data['order_id'];
            } else {
                $order_id = 0;
            }
        }

        $this->load->model('checkout/order');
        $order_info = $this->model_checkout_order->getOrder($order_id);

        try {

            if ( ! $order_info) {
                throw new Exception($this->language->get('error_order_id'));
            }
            $PaymentUid = $this->request->get['paymentUid'];

            if ( ! $PaymentUid) {
                throw new Exception($this->language->get('error_uid'));
            }


            $Currency = $this->request->get['currency'] ?? $this->session->data['currency'];
            
            $Amount   = $this->currency->format((float)$order_info['total'], $Currency, format: false);
            
            $Currency = $this->correctCurrency($Currency);
            
            // $Amount   = $this->currency->format((float)$order_info['total'], $Currency);

            // var_dump($Currency);
            // die;
            
            if ($Currency === "IRR") {
                $Currency = 'IRT';
                $Amount   /= 10;
            }


            $ApiKey = $this->config->get('payment_payment_4_pin');    //Required

            $parameters = [
                'amount'     => $Amount,
                'paymentUid' => $PaymentUid,
                'currency'   => $Currency,
            ];
            



            $url     = "https://service.payment4.com/api/v1/payment/verify";
            $headers = [
                "x-api-key: $ApiKey",
                "Content-Type: application/json",
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($parameters));

            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($response === false) {
                throw new Exception($this->language->get('error_connect_verify'));
            }
            curl_close($ch);
            
            // print_r($response);
            // die;
            
            $responseData = json_decode($response, true);

            if ($httpcode == 200) {
                // Process the verification data
                $paymentStatus    = strtolower($responseData["paymentStatus"]);
                $amountDifference = $responseData["amountDifference"] ?? null;
                $verified         = $responseData["verified"];
                $comment          = $this->language->get('text_uid') . '<mark class="text-secondary"><strong>' . $PaymentUid . '</strong></mark>';

                if (isset($verified) && $verified) {
                    $comment .= '<br/>' . $this->language->get("text_$paymentStatus");
                    if ($amountDifference) {
                        $comment .= '<br/>' . $amountDifference;
                    }
                    $order_status_id = $this->config->get('payment_payment_4_order_status_id');


                    // Add history with the discount applied message
                    $this->model_checkout_order->addHistory(
                        $order_id,
                        $order_status_id,
                        $comment,
                        true
                    );

                    $data['results']         = $comment;
                    $data['button_continue'] = $this->language->get('button_continue');
                    $data['continue']        = $this->url->link('checkout/success', $default_lang);
                } else {
                    $comment         .= '<br/>' . $this->language->get("error_mismatch");
                    $order_status_id = 10; // failed
                    $this->model_checkout_order->addHistory(
                        $order_id,
                        $order_status_id,
                        $comment,
                        true
                    );
                    throw new Exception($this->language->get('error_mismatch'));
                }
            } else {

                if ($responseData['errorCode']) {
                    $errorCode = $responseData["errorCode"];
                } else {
                    $errorCode = 'undefined';
                }
                $error = $errorCode . ' -  ' . $this->language->get("error_status_$errorCode");
                throw new Exception($error);
            }
        } catch (Exception $e) {
            $data['error_warning']   = $e->getMessage();
            $data['button_continue'] = $this->language->get('button_view_cart');
            $data['continue']        = $this->url->link('checkout/cart', $default_lang);
        }

        $data['column_left']    = $this->load->controller('common/column_left');
        $data['column_right']   = $this->load->controller('common/column_right');
        $data['content_top']    = $this->load->controller('common/content_top');
        $data['content_bottom'] = $this->load->controller('common/content_bottom');
        $data['footer']         = $this->load->controller('common/footer');
        $data['header']         = $this->load->controller('common/header');

        $this->response->setOutput($this->load->view('extension/payment_4/payment/payment_4_confirm', $data));
    }


    private function correctCurrency($currency)
    {
        $rial  = ['RLS', 'IRR', "RIAL"];
        $toman = ['TOM', 'TOMAN', 'IRTOMAN', 'TOMANS'];

        if (in_array($currency, $rial)) {
            return 'IRR';
        }
        if (in_array($currency, $toman)) {
            return 'IRT';
        }

        return $currency;
    }

    /**
     * @throws Exception
     */
    public function correctLanguage($lang)
    {
        $langs    = ['fa', 'en'];
        $language = substr($lang, 0, 2);
        if (in_array(strtolower($language), $langs)) {
            return $language;
        }

        return 'en';
    }

//    public function encrypt($value)
//    {
//        $key    = $this->config->get('config_encryption');
//        $my_key = hash('sha256', $key, true);
//
//        return strtr(
//            base64_encode(mcrypt_encrypt(MCRYPT_RIJNDAEL_256, hash('sha256', $my_key, true), $value, MCRYPT_MODE_ECB)),
//            '+/=',
//            '-_,'
//        );
//    }
//
//    public function decrypt($value)
//    {
//        $key    = $this->config->get('config_encryption');
//        $my_key = hash('sha256', $key, true);
//
//        return trim(
//            mcrypt_decrypt(
//                MCRYPT_RIJNDAEL_256,
//                hash('sha256', $my_key, true),
//                base64_decode(strtr($value, '-_,', '+/=')),
//                MCRYPT_MODE_ECB
//            )
//        );
//    }
}
