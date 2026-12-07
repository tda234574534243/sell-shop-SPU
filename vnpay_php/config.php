<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
  
$vnp_TmnCode = getenv('VNPAY_TMN_CODE') ?: "E1FHLKD5";
$vnp_HashSecret = getenv('VNPAY_HASH_SECRET') ?: "ELJYGMDDOBNYIBSULHRMKTSCNNNOXGVG";
$vnp_Url = getenv('VNPAY_PAYMENT_URL') ?: "https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html";
$vnp_Returnurl = getenv('VNPAY_RETURN_URL') ?: "http://localhost:8080/sell-shop-SPU/vnpay_php/vnpay_return.php";
$vnp_IpnUrl = getenv('VNPAY_IPN_URL') ?: "";
$vnp_apiUrl = "http://sandbox.vnpayment.vn/merchant_webapi/merchant.html";
$apiUrl = "https://sandbox.vnpayment.vn/merchant_webapi/api/transaction";
//Config input format
//Expire
$startTime = date("YmdHis");
$expire = date('YmdHis',strtotime('+15 minutes',strtotime($startTime)));
