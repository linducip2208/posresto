<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pesanan diterima — {{ $outlet->name }}</title>
<style>body{font-family:system-ui,sans-serif;background:#faf7f2;color:#222;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center}main{background:#fff;border-radius:16px;padding:28px;max-width:420px;margin:16px;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.1)}.ok{font-size:48px}h1{font-size:20px;margin:8px 0}code{background:#f1f5f9;padding:4px 10px;border-radius:8px;font-size:18px}a{display:inline-block;margin-top:14px;color:#0f766e}</style>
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
    fetch('{{ url('/qr/'.$outlet->code.'/status/'.$order->id) }}',{headers:{'X-Requested-With':'XMLHttpRequest'}})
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
