<?php
function q($sql,$args=[]){throw new LogicException('No database needed');}
require __DIR__.'/../public/personal-offers.php';
require __DIR__.'/../public/invoice-design.php';
require __DIR__.'/../private/mailer.php';
function expect($v,$m){if(!$v)throw new RuntimeException($m);}
expect(offerDate('2027-02-28')&&!offerDate('2027-02-29'),'Strict expiration date');
expect(invoiceCents('3580.05')===358005&&invoiceCents('-0.10')===-10,'Integer cents');
$s=invoiceSummary(350000,[['type'=>'payment','amount'=>150000],['type'=>'refund','amount'=>25000],['type'=>'pending','amount'=>10000]]);
expect($s['net']===125000&&$s['balance']===225000&&$s['pending']===10000,'Payment, refund, pending balance');
expect(invoiceSummary(100,[['type'=>'payment','amount'=>150]])['overpaid']===50,'Overpayment');
expect(invoiceDesignValidate(['theme'=>'classic','issuer'=>'ONB','address'=>'','note'=>''])['theme']==='classic','Valid template');
try{invoiceDesignValidate(['theme'=>'<script>','issuer'=>'ONB','address'=>'','note'=>'']);throw new LogicException('Invalid template accepted');}catch(RuntimeException $e){}
expect(onbPromoDesign(['url'=>'https://ournextboarding.com/?page=my_offers&utm_source=onb_email'])['url']!=='','Private email CTA');
echo "Private offer and invoice checks passed\n";
