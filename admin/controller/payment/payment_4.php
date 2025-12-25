<?php
namespace Opencart\Admin\Controller\Extension\Payment4\Payment;
/**
 * Class Payment4
 *
 * @package Opencart\Admin\Controller\Extension\Payment4\Payment
 */
class Payment4 extends \Opencart\System\Engine\Controller
{
    private array $error = [];
    /**
     * @return void
     */
    public function index(): void
    {
        $this->load->language('extension/payment_4/payment/payment_4');

        $this->document->setTitle(strip_tags($this->language->get('heading_title')));

        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        if (isset($this->error['pin'])) {
            $data['error_pin'] = $this->error['pin'];
        } else {
            $data['error_pin'] = '';
        }

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')
        ];

        $data['breadcrumbs'][] = [
            'text' => strip_tags($this->language->get('heading_title')),
            'href' => $this->url->link('extension/payment_4/payment/payment_4', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['save'] = $this->url->link('extension/payment_4/payment/payment_4.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');

        $data['text_payment_4'] = $this->language->get('text_payment_4');

        if (!empty($data['payment_payment_4_order_status_id'])){
            $data['payment_payment_4_order_status_id'] = $this->config->get('payment_payment_4_order_status_id');
        }else{
            $data['payment_payment_4_order_status_id'] = 1;
        }
        $data['payment_payment_4_pin'] = $this->config->get('payment_payment_4_pin');
        $this->load->model('localisation/order_status');

        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        $data['payment_payment_4_geo_zone_id'] = $this->config->get('payment_payment_4_geo_zone_id');

        $this->load->model('localisation/geo_zone');

        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        $data['payment_payment_4_status'] = $this->config->get('payment_payment_4_status');
        $data['payment_payment_4_sandbox'] = $this->config->get('payment_payment_4_sandbox');

        $data['payment_payment_4_sort_order'] = $this->config->get('payment_payment_4_sort_order');

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $data['language'] = $this->config->get('config_language_admin');

        $this->response->setOutput($this->load->view('extension/payment_4/payment/payment_4', $data));
    }

    public function save(): void {
        $this->load->language('extension/payment_4/payment/payment_4');
        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/payment_4/payment/payment_4')) {
            $json['error']['warning'] = $this->language->get('error_permission');
        }

//        if (!$this->request->post['payment_payment_4_pin']) {
//            $json['error']['pin'] = $this->language->get('error_pin');
//        }

        if (!$json) {
            $this->load->model('setting/setting');

//            echo '<pre>' . print_r($this->request->post, true) . '</pre>';
//            die;
            $this->model_setting_setting->editSetting('payment_payment_4', $this->request->post);

            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}