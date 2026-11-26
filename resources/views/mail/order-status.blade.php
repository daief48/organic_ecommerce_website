<div style="font-family:sans-serif;max-width:520px;margin:auto;color:#1c3327">
    <h2 style="color:#1d4d28">{{ shop_name() }}</h2>
    <p>প্রিয় {{ $order->customer_name }},</p>
    <p>আপনার অর্ডার <strong>{{ $order->order_number }}</strong> এর বর্তমান অবস্থা: <strong>{{ $order->status_label }}</strong></p>
    <p>সর্বমোট: <strong>{{ money($order->total) }}</strong> ({{ $order->payment_method_label }})</p>
    <p>ধন্যবাদ আমাদের সাথে থাকার জন্য।</p>
</div>
