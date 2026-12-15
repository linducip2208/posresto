<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pesanan diterima — {{ $outlet->name }}</title>
<style>
body{font-family:'Instrument Sans',system-ui,sans-serif;background:#f5f6f8;color:#0b1220;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center}
main{background:#fff;border:1px solid #e4e8f0;border-radius:20px;padding:32px 28px;max-width:420px;margin:16px;text-align:center;box-shadow:0 28px 60px -38px rgba(11,18,32,.4)}
.ok{width:64px;height:64px;margin:0 auto 14px;border-radius:18px;background:#1d4ed8;color:#fff;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700}
h1{font-size:21px;letter-spacing:-.02em;margin:8px 0}
code{background:#f4f5f8;border:1px solid #e4e8f0;padding:4px 10px;border-radius:8px;font-size:16px;font-family:'JetBrains Mono',monospace}
a{display:inline-block;margin-top:16px;padding:11px 18px;border-radius:10px;background:#0b1220;color:#fff;text-decoration:none;font-weight:600;font-size:14px}
</style>
</head>
<body>
<main>
<div class="ok">✅</div>
<h1>Pesanan diterima!</h1>
<p>No. order: <code>{{ $order->order_number }}</code></p>
<p>Total: <strong>Rp {{ number_format($order->total_amount,0,',','.') }}</strong><br>Silakan bayar di kasir. Dapur sudah menerima pesanan Anda.</p>
<p id="qrStatus" class="small">Status dapur: <span id="qrState">menyiapkan...</span></p>
<a href="{{ url('/qr/'.$outlet->code) }}">Pesan lagi</a>
<script>
(function(){
var el=document.getElementById('qrState');
function poll(){
    fetch('{{ $statusUrl }}',{headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.ok?r.json():null;})
    .then(function(j){
        if(!j)return;
        var states=j.tickets.map(function(t){return t.station+': '+t.status;}).join(' • ');
        el.textContent=(j.kitchen_ready?'SIAP DISAJIKAN 🎉':('menyiapkan... '+states))+' | bayar: '+j.payment_status;
        if(!j.kitchen_ready){setTimeout(poll,15000);}
    })
    .catch(function(){setTimeout(poll,30000);});
}
setTimeout(poll,10000);
})();
</script>
</main>
</body>
</html>
