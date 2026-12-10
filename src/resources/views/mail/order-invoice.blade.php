{{-- Faktura albo korekta zamówienia (Mail\OrderInvoiceMail): numer dokumentu i zamówienia, PDF w załączniku. $order
(Models\Order), $invoiceNumber, $correction. --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::order_invoice.greeting', ['name' => $order->name]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email($correction ? 'shop::order_invoice.correction_lead' : 'shop::order_invoice.lead', ['number' => $invoiceNumber, 'order' => $order->number]) }}</p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('shop::order_invoice.attachment') }}</p>
@endsection
