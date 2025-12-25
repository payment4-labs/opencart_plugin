<?php

namespace Opencart\Catalog\Model\Extension\Payment4\Total;

class Payment4 extends \Opencart\System\Engine\Model
{
    public function getTotal(array &$totals, array &$taxes, float &$total)
    {
        // Get the order total from the cart
        $orderTotal = $this->cart->getTotal();

        $this->load->language('extension/payment_4/total/payment_4');

        $discountPercent = (int)$this->config->get('total_payment_4_discount_percent') / 100;
        if (isset($this->session->data['payment_method']['code']) && $this->session->data['payment_method']['code'] == 'payment_4.payment_4') {
            $discount = $orderTotal * $discountPercent;

            $totals[] = array(
                'extension'  => 'payment_4',
                'code'       => 'payment_4',
                'title'      => $this->language->get('text_discount'),
                'value'      => -$discount,
                'sort_order' => 2,
            );

            $total -= $discount;
        }
    }

}