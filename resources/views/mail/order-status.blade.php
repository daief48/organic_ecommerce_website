<div style="font-family:sans-serif;max-width:520px;margin:auto;color:#1c3327">
    <h2 style="color:#1d4d28">{{ shop_name() }}</h2>
    <p>প্রিয় {{ $order->customer_name }},</p>
    <p>আপনার অর্ডার <strong>{{ $order->order_number }}</strong> এর বর্তমান অবস্থা: <strong>{{ $order->status_label }}</strong></p>
    <p>সর্বমোট: <strong>{{ money($order->total) }}</strong> ({{ $order->payment_method_label }})</p>
    @if ($order->advance_amount > 0)
        <p>অগ্রিম: <strong>{{ money($order->advance_amount) }}</strong> ({{ $order->advance_verified_at ? 'যাচাই হয়েছে' : 'যাচাই বাকি' }})</p>
        @if ($order->status !== 'cancelled')
            <p>বাকি দিতে হবে: <strong>{{ money($order->amount_due) }}</strong></p>
        @endif
    @endif
    <p>ধন্যবাদ আমাদের সাথে থাকার জন্য।</p>
</div>
