<?php
namespace Opencart\Admin\Controller\Extension\Payment4\Total;
/**
 * Class Payment4
 *
 * @package Opencart\Admin\Controller\Extension\Payment4\Total
 */
class Payment4 extends \Opencart\System\Engine\Controller {
    /**
     * @return void
     */
    public function index(): void {
        $this->load->language('extension/payment_4/total/payment_4');

        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=total')
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/opencart/total/payment_4', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['save'] = $this->url->link('extension/payment_4/total/payment_4.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=total');

        $data['total_payment_4_status'] = $this->config->get('total_payment_4_status');
        $data['total_payment_4_discount_percent'] = $this->config->get('total_payment_4_discount_percent');
//        $data['total_payment_4_sort_order'] = $this->config->get('total_payment_4_sort_order');
        $data['language'] = $this->config->get('config_language_admin');

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/payment_4/total/payment_4', $data));
    }

    /**
     * @return void
     */
    public function save(): void {
        $this->load->language('extension/payment_4/total/payment_4');

        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/payment_4/total/payment_4')) {
            $json['error'] = $this->language->get('error_permission');
        }

        if (!$json) {
            $this->load->model('setting/setting');

            $this->model_setting_setting->editSetting('total_payment_4', $this->request->post);

            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}