@php
  use App\Support\SampleOffer;
  $lines = $order->pricing_snapshot['lines'] ?? [];
  $text = "font-family:'Source Sans 3','Segoe UI',Arial,sans-serif;color:#202520;font-size:16px;line-height:1.55;";
  $small = "font-family:'Source Sans 3','Segoe UI',Arial,sans-serif;color:#6a645c;font-size:14px;line-height:1.5;";
  $title = "font-family:Mulish,'Segoe UI',Arial,sans-serif;color:#574741;font-weight:600;";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f1ec;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ec;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e4ddd4;border-radius:12px;">
  <tr><td style="padding:24px 24px 20px;border-bottom:1px solid #e4ddd4;">
    <a href="{{ url('/') }}" style="font-family:Poppins,'Segoe UI',Arial,sans-serif;font-size:17px;letter-spacing:3px;color:#65534c;text-decoration:none;text-transform:uppercase;">Royal Indian Stones</a>
  </td></tr>
  <tr><td style="padding:28px 24px 8px;">
    <h1 style="{{ $title }}margin:0 0 14px;font-size:26px;line-height:1.25;">{{ $heading }}</h1>
    @foreach($intro as $paragraph)<p style="{{ $text }}margin:0 0 12px;">{{ $paragraph }}</p>@endforeach
    <p style="{{ $text }}margin:20px 0 0;">Order reference<br><strong style="font-size:20px;">{{ $order->reference }}</strong></p>
  </td></tr>
  <tr><td style="padding:20px 24px 8px;">
    <table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:#bd4c2c;border-radius:6px;">
      <a href="{{ $button[1] }}" style="display:inline-block;padding:14px 22px;font-family:'Source Sans 3','Segoe UI',Arial,sans-serif;font-size:16px;font-weight:600;color:#ffffff;text-decoration:none;">{{ $button[0] }}</a>
    </td></tr></table>
  </td></tr>
  <tr><td style="padding:24px 24px 0;">
    <h2 style="{{ $title }}margin:0 0 6px;font-size:18px;">Your samples</h2>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    @foreach($lines as $line)
      <tr>
        <td width="80" style="padding:12px 14px 12px 0;border-bottom:1px solid #e4ddd4;vertical-align:top;">
          @if($line['image'])<img src="{{ asset($line['image']) }}" width="80" height="60" alt="" style="display:block;width:80px;height:60px;object-fit:cover;border-radius:6px;">@endif
        </td>
        <td style="padding:12px 0;border-bottom:1px solid #e4ddd4;vertical-align:top;">
          <strong style="{{ $text }}">{{ $line['name'] }}</strong><br>
          <span style="{{ $small }}">{{ collect([$line['sample_dimensions'] ?? null, $line['finish']])->filter()->implode(', ') }}</span>
        </td>
        <td align="right" style="{{ $text }}padding:12px 0;border-bottom:1px solid #e4ddd4;vertical-align:top;white-space:nowrap;">{{ $line['kind'] === 'weight' ? SampleOffer::kg($line['weight_kg']) : '× '.$line['quantity'] }}</td>
      </tr>
    @endforeach
      <tr><td colspan="2" style="{{ $text }}padding:14px 0 0;">Shipping</td><td align="right" style="{{ $text }}padding:14px 0 0;white-space:nowrap;">{{ (float) $order->shipping_amount > 0 ? SampleOffer::money($order->shipping_amount) : 'Free' }}</td></tr>
      <tr><td colspan="2" style="{{ $text }}padding:6px 0 0;"><strong>Total</strong></td><td align="right" style="{{ $text }}padding:6px 0 0;white-space:nowrap;"><strong>{{ SampleOffer::money($order->total) }} {{ $order->currency }}</strong></td></tr>
    </table>
  </td></tr>
  <tr><td style="padding:28px 24px 8px;">
    <h2 style="{{ $title }}margin:0 0 6px;font-size:18px;">Delivery address</h2>
    <p style="{{ $text }}margin:0;">@foreach($order->deliveryLines() as $row){{ $row }}@if(! $loop->last)<br>@endif @endforeach</p>
    @if($forAdmin ?? false)<p style="{{ $text }}margin:14px 0 0;">{{ $order->email }}<br>{{ $order->phone_country_code }} {{ $order->phone }}</p>@if($order->instructions)<p style="{{ $text }}margin:14px 0 0;">Customer note: {{ $order->instructions }}</p>@endif @endif
    @foreach($notes as $note)<p style="{{ $small }}margin:18px 0 0;">{{ $note }}</p>@endforeach
  </td></tr>
  <tr><td style="padding:24px;">
    <p style="{{ $small }}margin:0;padding-top:18px;border-top:1px solid #e4ddd4;">Questions? Email <a href="mailto:info@royalindianstones.com" style="color:#bd4c2c;">info@royalindianstones.com</a> or call <a href="tel:{{ \App\Models\CompanySetting::current()->phoneNumber() }}" style="color:#bd4c2c;">{{ \App\Models\CompanySetting::current()->phone }}</a>, and give your order reference.</p>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
