<?php

/**
 *
 * Cryptopay
 *
 * @package VirtueMart
 * @subpackage payment
 * Copyright (C) 2004 - 2022 Virtuemart Team. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * VirtueMart is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 * See /administrator/components/com_virtuemart/COPYRIGHT.php for copyright notices and details.
 *
 * http://virtuemart.net
 */

defined('_JEXEC') or die('Restricted access');
define('CRYPTOPAY_VIRTUEMART_EXTENSION_VERSION', '1.0.1');

if (!class_exists('vmPSPlugin'))
    require(JPATH_VM_PLUGINS . DS . 'vmpsplugin.php');

class plgVmPaymentCryptopay extends vmPSPlugin
{
    function __construct(&$subject, $config)
    {
        parent::__construct($subject, $config);

        $this->_loggable = TRUE;
        $this->tableFields = array_keys($this->getTableSQLFields());
        $this->_tablepkey = 'id';
        $this->_tableId = 'id';
        $varsToPush = $this->getVarsToPush();

        $this->setConfigParameterable($this->_configTableFieldName, $varsToPush);
    }

    public function getVmPluginCreateTableSQL()
    {
        return $this->createTableSQL('Payment Cryptopay Table');
    }

    /**
     * This function is used to define the column names to be added in the payment table creation.
     */
    function getTableSQLFields()
    {
        $SQLfields = array(
            'id' => 'int(1) UNSIGNED NOT NULL AUTO_INCREMENT',
            'virtuemart_order_id' => 'int(1) UNSIGNED',
            'order_number' => 'char(64)',
            'virtuemart_paymentmethod_id' => 'mediumint(1) UNSIGNED',
            'payment_name' => 'varchar(5000)',
            'payment_order_total' => 'decimal(15,5) NOT NULL DEFAULT \'0.00000\'',
            'payment_currency' => 'char(3)'
        );

        return $SQLfields;
    }

    function getCosts(VirtueMartCart $cart, $method, $cart_prices)
    {
        return 0;
    }

    /**
     * This function is called After plgVmOnCheckAutomaticSelectedPayment
     * Checks if the payment conditions are fulfilled for the payment method.
     * If you want to show/hide the payment plugin on some specific conditions then this function is very useful.
     */
    protected function checkConditions($cart, $method, $cart_prices)
    {
        return true;
    }

    /**
     * It creates the plugin specific database table for your plugin further working.
     */
    function plgVmOnStoreInstallPaymentPluginTable($jplugin_id)
    {
        return $this->onStoreInstallPluginTable($jplugin_id);
    }

    /**
     * This function is used to calculate the price of the payment method. Price calculation is done on
     * checkbox selection of payment method at cart view.
     * If you forget to add this function in your plugin code,
     * your payment plugin will not be selectable at all on the cart view.
     */
    public function plgVmonSelectedCalculatePricePayment(VirtueMartCart $cart, array &$cart_prices, &$cart_prices_name)
    {
        return $this->onSelectedCalculatePrice($cart, $cart_prices, $cart_prices_name);
    }

    function plgVmgetPaymentCurrency($virtuemart_paymentmethod_id, &$paymentCurrencyId)
    {
        if (!($method = $this->getVmPluginMethod($virtuemart_paymentmethod_id)))
            return NULL;

        if (!$this->selectedThisElement($method->payment_element))
            return false;

        $this->getPaymentCurrency($method);

        $paymentCurrencyId = $method->payment_currency;

        return;
    }

    /**
     * This function is first called when you finally setup the configuration of payment plugin and redirect to the
     * cart view on store.
     * In case you have set your payment plugin as the default payment method by VirtueMart’s Configuration,
     * this function is used.
     */
    function plgVmOnCheckAutomaticSelectedPayment(VirtueMartCart $cart, array $cart_prices = array(), &$paymentCounter)
    {
        return $this->onCheckAutomaticSelected($cart, $cart_prices, $paymentCounter);
    }

    /**
     * This function is triggered after plgVmConfirmedOrder, to display the payment related information in order.
     */
    public function plgVmOnShowOrderFEPayment($virtuemart_order_id, $virtuemart_paymentmethod_id, &$payment_name)
    {
        $this->onShowOrderFE($virtuemart_order_id, $virtuemart_paymentmethod_id, $payment_name);
    }

    function plgVmonShowOrderPrintPayment($order_number, $method_id)
    {
        return $this->onShowOrderPrint($order_number, $method_id);
    }

    function plgVmDeclarePluginParamsPayment($name, $id, &$data)
    {
        return $this->declarePluginParams('payment', $name, $id, $data);
    }

    /**
     * You can get the saved plugin configuration values by the help of this function’s parameter.
     * This function is called whenever you try to update the configuration of the payment plugin.
     */
    function plgVmDeclarePluginParamsPaymentVM3(&$data)
    {
        return $this->declarePluginParams('payment', $data);
    }

    /**
     * Used for storing values of payment plugins configuration in database table.
     */
    function plgVmSetOnTablePluginParamsPayment($name, $id, &$table)
    {
        return $this->setOnTablePluginParams($name, $id, $table);
    }

    /**
     * This is a required function for your payment plugin and called after plgVmonSelectedCalculatePricePayment.
     * This function is used to display the payment plugin name on cart view payment option list.
     * This function has a parameter $html by the help of which you can add additional view,
     * if required to be shown with payment name.
     */
    function plgVmDisplayListFEPayment(VirtueMartCart $cart, $selected = 0, &$htmlIn)
    {
        $session = JFactory::getSession();
        $errors = $session->get('errorMessages', 0, 'vm');

        if ($errors != "") {
            $errors = unserialize($errors);
            $session->set('errorMessages', "", 'vm');
        } else
            $errors = array();

        return $this->displayListFE($cart, $selected, $htmlIn);
    }

    public function getGMTTimeStamp()
    {
        $tz_minutes = date('Z') / 60;

        if ($tz_minutes >= 0)
            $tz_minutes = '+' . sprintf("%03d", $tz_minutes);

        $stamp = date('YdmHis000000') . $tz_minutes;

        return $stamp;
    }

    /**
     * Callback function
     */
    function plgVmOnPaymentNotification()
    {
        $request = file_get_contents('php://input');
        $body = json_decode($request, true);

        if (!isset($body['type'], $body['data']) || $body['type'] != 'Invoice') {
            return NULL;
        }

        $data = $body['data'];
        if (!isset($data['custom_id']) || !is_string($data['custom_id'])
            || !preg_match('/^virtuemart_order_([1-9][0-9]*)(?:_([0-9a-f]{32}))?$/D', $data['custom_id'], $matches)) {
            return NULL;
        }
        $virtuemartOrderId = (int) $matches[1];
        $token = isset($matches[2]) ? $matches[2] : '';

        if (!$this->lockOrder($virtuemartOrderId)) {
            $this->respondError(500, 'Webhook receive error.');
        }

        $modelOrder = VmModel::getModel('orders');
        $order = $modelOrder->getOrder($virtuemartOrderId);

        if (empty($order['details']['BT'])) {
            return NULL;
        }
        $method = $this->getVmPluginMethod($order['details']['BT']->virtuemart_paymentmethod_id);

        if (!$method || !$this->selectedThisElement($method->payment_element)) {
            return NULL;
        }

        $signature = isset($_SERVER['HTTP_X_CRYPTOPAY_SIGNATURE']) ? $_SERVER['HTTP_X_CRYPTOPAY_SIGNATURE'] : '';
        if (!$this->validateCallback($request, $signature, $method)) {
            $this->respondError(403, 'Webhook validation failed.');
        }

        if (!isset($data['status'])) {
            return NULL;
        }

        // Orders without a stored payment were sent to Cryptopay by version 1.0.0, without a token
        $isLegacy = $token === '' && !$this->getDataByOrderId($virtuemartOrderId);
        if (!$isLegacy && !$this->isTokenValid($order, $token)) {
            return NULL;
        }

        // The order gets the pending status before the redirect, a late "new" must not roll back a paid order
        if ($data['status'] == 'new') {
            return NULL;
        }

        $isOverpaid = isset($data['status_context']) && $data['status_context'] == 'overpaid';
        if ($data['status'] == 'completed' || $data['status'] == 'unresolved' && $isOverpaid) {
            if (!$this->validateAmount($order, $method, $data)) {
                $this->rejectAmount($order, $method, $data);
                return NULL;
            }
            // A repeated callback must not roll back an order that is already being processed
            if (!$this->wasPaid($order, $method)) {
                $this->updateOrderStatus($method->paid_status, $virtuemartOrderId, $order);
            }
            return NULL;
        }

        if ($data['status'] == 'cancelled' || $data['status'] == 'refunded' || $data['status'] == 'unresolved') {
            // Only a refund may cancel an order that is already paid
            if ($data['status'] == 'refunded' || $this->isPending($order, $method)) {
                $this->updateOrderStatus($method->canceled_status, $virtuemartOrderId, $order);
            }
            return NULL;
        }

        die();
    }

    /**
     * This function is triggered when the user click on the Confirm Purchase button on cart view.
     * You can store the transaction/order related details using this function.
     */
    function plgVmConfirmedOrder($cart, $order)
    {
        if (!($method = $this->getVmPluginMethod($order['details']['BT']->virtuemart_paymentmethod_id)))
            return NULL;

        if (!$this->selectedThisElement($method->payment_element))
            return false;

        if (!class_exists('VirtueMartModelOrders'))
            require(JPATH_VM_ADMINISTRATOR . DS . 'models' . DS . 'orders.php');

        if (!class_exists('VirtueMartModelCurrency'))
            require(JPATH_VM_ADMINISTRATOR . DS . 'models' . DS . 'currency.php');

        vmLanguage::loadJLang('com_virtuemart', true);
        vmLanguage::loadJLang('com_virtuemart_orders', true);

        $orderID = $order['details']['BT']->virtuemart_order_id;

        $modelOrder = new VirtueMartModelOrders();
        $orderModel = $modelOrder->getOrder($orderID);
        $orderModel['order_status'] = $method->pending_status;
        $orderModel['virtuemart_order_id'] = $orderID;
        $orderModel['customer_notified'] = 1;
        $modelOrder->updateStatusForOneOrder($orderID, $orderModel, true);

        list($totalInCurrency, $currency_code_3) = $this->getInvoiceAmount($order, $method);

        // The callback is compared with this amount, the exchange rate may change before it comes
        $this->storePSPluginInternalData(array(
            'virtuemart_order_id' => $orderID,
            'order_number' => $order['details']['BT']->order_number,
            'virtuemart_paymentmethod_id' => $order['details']['BT']->virtuemart_paymentmethod_id,
            'payment_name' => $method->payment_name,
            'payment_order_total' => $totalInCurrency,
            'payment_currency' => $currency_code_3
        ));

        // Without the saved amount the payment could not be checked when the callback comes
        $payment = $this->getDataByOrderId($orderID);
        if (!$payment || $payment->payment_currency !== $currency_code_3
            || abs($payment->payment_order_total - $totalInCurrency) > 0.00001) {
            $this->logInfo('Cryptopay: the invoice amount was not saved (order ' . $orderID . ')', 'error', true);
            $app = JFactory::getApplication();
            $app->enqueueMessage('The payment could not be started, please contact the shop', 'error');
            $app->redirect(JRoute::_('index.php?option=com_virtuemart&view=cart', false));
            return false;
        }

        $token = $this->getOrderToken($order);

        $params = array(
            'customId' => 'virtuemart_order_' . $orderID . '_' . $token,
            'widgetKey' => $method->widget_key,
            'isShowQr' => $method->qr_code == 1 ? 'true' : 'false',
            'theme' => $method->theme,
            'priceCurrency' => $currency_code_3,
            'priceAmount' => $totalInCurrency,
            'successRedirectUrl' => (JROUTE::_(JURI::root() . 'index.php?option=com_virtuemart&view=pluginresponse&task=pluginresponsereceived&on=' . $order['details']['BT']->order_number . '&pm=' . $order['details']['BT']->virtuemart_paymentmethod_id)),
            'unsuccessRedirectUrl' => (JROUTE::_(JURI::root() . 'index.php?option=com_virtuemart&view=pluginresponse&task=pluginUserPaymentCancel&on=' . $orderID . '&pm=' . $order['details']['BT']->virtuemart_paymentmethod_id . '&token=' . $token))
        );

        $redirectUrl = $method->environment == 'sandbox'
            ? 'https://pay-business-sandbox.cryptopay.me'
            : 'https://business-pay.cryptopay.me';

        $url = $redirectUrl . '?' . http_build_query($params);
        header('Location: ' . $url);
        // $cart->emptyCart();
        exit;
    }

    /**
     * This event is fired when the  method returns to the shop after the transaction
     * @param $html
     * @return bool|null
     */
    function plgVmOnPaymentResponseReceived(&$html)
    {
        if (!class_exists('VirtueMartCart'))
            require(JPATH_VM_SITE . DS . 'helpers' . DS . 'cart.php');
        $cart = VirtueMartCart::getCart();
        $cart->emptyCart();
        return true;
    }

    /**
     * This event is fired when the  method returns to the shop after failed transaction
     * @return bool
     */
    function plgVmOnUserPaymentCancel()
    {
        if (!class_exists('VirtueMartModelOrders'))
            require(JPATH_VM_ADMINISTRATOR . DS . 'models' . DS . 'orders.php');
        $orderId = vRequest::getInt('on');
        if (!$orderId || !$this->lockOrder($orderId)) {
            return NULL;
        }

        $order = VmModel::getModel('orders')->getOrder($orderId);
        if (empty($order['details']['BT'])) {
            return NULL;
        }

        // VirtueMart calls this for every payment plugin, so the order may belong to another one
        $method = $this->getVmPluginMethod($order['details']['BT']->virtuemart_paymentmethod_id);
        if (!$method || !$this->selectedThisElement($method->payment_element)) {
            return NULL;
        }

        // The order id can be guessed, and a paid order must not be changed by a link
        if ($this->isTokenValid($order, vRequest::getCmd('token', '')) && $this->isPending($order, $method)) {
            $this->handlePaymentUserCancel($orderId);
        }
        return true;
    }

    /**
     * Two callbacks may come at the same moment. The second one waits here and then reads
     * the order already changed by the first one. The lock is released when the request ends.
     */
    private function lockOrder($orderId)
    {
        $db = JFactory::getDbo();
        $name = 'cryptopay_' . md5(JFactory::getConfig()->get('db') . $db->getPrefix() . (int) $orderId);
        $db->setQuery('SELECT GET_LOCK(' . $db->quote($name) . ', 10)');
        return (bool) $db->loadResult();
    }

    /**
     * An error code makes a rejected callback visible in the callback history
     */
    private function respondError($code, $message)
    {
        http_response_code($code);
        exit($message);
    }

    /**
     * The order password itself must not be sent: it gives access to the guest order page
     */
    private function getOrderToken($order)
    {
        $details = $order['details']['BT'];
        return substr(hash_hmac('sha256', 'cryptopay_' . $details->virtuemart_order_id, (string) $details->order_pass), 0, 32);
    }

    private function isTokenValid($order, $token)
    {
        // Without a password the token could be calculated by anyone
        return !empty($order['details']['BT']->order_pass)
            && hash_equals($this->getOrderToken($order), (string) $token);
    }

    /**
     * The current status is not enough: a paid order may already be shipped or refunded
     */
    private function wasPaid($order, $method)
    {
        foreach ($order['history'] as $record) {
            if ($record->order_status_code === $method->paid_status) {
                return true;
            }
        }
        return $order['details']['BT']->order_status === $method->paid_status;
    }

    private function isPending($order, $method)
    {
        return $order['details']['BT']->order_status === $method->pending_status;
    }

    /**
     * Validate the callback request
     */
    private function validateCallback($body, $signature, $method)
    {
        $callbackSecret = (string) $method->callback_secret;
        // With an empty secret anyone could sign a callback with any amount
        if (trim($callbackSecret) === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $body, $callbackSecret);
        return hash_equals($expected, (string) $signature);
    }

    /**
     * Order total in the currency of the payment method
     * @return array amount and currency code
     */
    private function getInvoiceAmount($order, $method)
    {
        $currencyId = $method->currency_id;
        if (empty($currencyId)) {
            // No currency is chosen in the payment method, so the total stays in the vendor currency
            $this->getPaymentCurrency($method);
            $currencyId = $method->payment_currency;
        }

        $currency = CurrencyDisplay::getInstance($currencyId);
        $total = $currency->convertCurrencyTo($currencyId, $order['details']['BT']->order_total, false);

        return array(round($total, 2), shopFunctions::getCurrencyByID($currencyId, 'currency_code_3'));
    }

    /**
     * The invoice amount comes from the buyer's browser, so it must be compared with the order
     */
    private function validateAmount($order, $method, $data)
    {
        if (!isset($data['price_amount'], $data['price_currency']) || !is_numeric($data['price_amount'])) {
            return false;
        }

        $payment = $this->getDataByOrderId($order['details']['BT']->virtuemart_order_id);
        if ($payment && !empty($payment->payment_currency)) {
            $total = $payment->payment_order_total;
            $currency = $payment->payment_currency;
        } else {
            // The order was sent to Cryptopay by a version that did not store the amount
            list($total, $currency) = $this->getInvoiceAmount($order, $method);
        }

        return $currency === $data['price_currency']
            && (float) $total <= (float) $data['price_amount'] + 0.000001;
    }

    /**
     * Only a pending order is canceled: a fake invoice must not affect an order that is already paid
     */
    private function rejectAmount($order, $method, $data)
    {
        $amount = isset($data['price_amount']) ? (float) $data['price_amount'] : '-';
        $currency = isset($data['price_currency'])
            ? preg_replace('/[^A-Za-z0-9]/', '', (string) $data['price_currency'])
            : '-';
        $message = 'Cryptopay: invoice amount ' . $amount . ' ' . $currency
            . ' does not match the order, check the payment manually';
        $orderId = $order['details']['BT']->virtuemart_order_id;

        $this->logInfo($message . ' (order ' . $orderId . ')', 'error', true);

        if ($this->isPending($order, $method)) {
            $order['comments'] = $message;
            // The comment is for the shop, so the customer does not get it by email
            $this->updateOrderStatus($method->canceled_status, $orderId, $order, 0);
        }
    }

    /**
     * Update order status
     */
    private function updateOrderStatus($status, $virtuemartOrderId, $order, $notifyCustomer = 1)
    {
        $modelOrder = new VirtueMartModelOrders();
        $order['order_status'] = $status;
        $order['virtuemart_order_id'] = $virtuemartOrderId;
        $order['customer_notified'] = $notifyCustomer;

        $modelOrder->updateStatusForOneOrder($virtuemartOrderId, $order, true);
    }
}

defined('_JEXEC') or die('Restricted access');

if (!class_exists('VmConfig'))
    require(JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_virtuemart' . DS . 'helpers' . DS . 'config.php');

if (!class_exists('ShopFunctions'))
    require(JPATH_VM_ADMINISTRATOR . DS . 'helpers' . DS . 'shopfunctions.php');

defined('JPATH_BASE') or die();
