<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $outlet->name }} — Menu</title>
<style>
*{box-sizing:border-box}body{font-family:system-ui,-apple-system,sans-serif;margin:0;background:#faf7f2;color:#222}
header{position:sticky;top:0;background:#0f766e;color:#fff;padding:14px 16px}
header h1{margin:0;font-size:18px}header p{margin:2px 0 0;font-size:13px;opacity:.9}
main{padding:12px 12px 120px;max-width:640px;margin:0 auto}
.card{background:#fff;border-radius:12px;padding:12px;margin-bottom:10px;box-shadow:0 1px 3px rgba(0,0,0,.08)}
.row{display:flex;justify-content:space-between;align-items:center;gap:8px}
.name{font-weight:700}.price{color:#0f766e;font-weight:700;white-space:nowrap}
.mods{font-size:12px;color:#666;margin-top:4px}
.qty{display:flex;align-items:center;gap:8px;margin-top:8px}
.qty button{width:32px;height:32px;border-radius:8px;border:1px solid #0f766e;background:#fff;color:#0f766e;font-size:18px}
.qty input{width:44px;text-align:center;border:1px solid #ddd;border-radius:8px;height:32px}
.note{width:100%;margin-top:6px;border:1px solid #ddd;border-radius:8px;padding:6px;font-size:13px}
footer{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid #eee;padding:10px 12px}
footer .row{max-width:640px;margin:0 auto}
#cartBtn{background:#0f766e;color:#fff;border:0;border-radius:10px;padding:12px 18px;font-size:16px;font-weight:700;width:100%}
.buyer{width:100%;margin-bottom:8px;border:1px solid #ddd;border-radius:10px;padding:10px;font-size:15px}
</style>
</head>
<body>
<header><h1>{{ $outlet->name }}</h1><p>QR Menu @if($table)&middot; Meja {{ $table->name }}@endif &middot; bayar di kasir</p></header>
<main>
@foreach($items as $m)
<div class="card" data-item="{{ $m->id }}" data-price="{{ $m->display_price ?? $m->selling_price }}" data-name="{{ $m->name }}">
    <div class="row"><span class="name">{{ $m->name }}</span><span class="price">Rp {{ number_format($m->display_price ?? $m->selling_price,0,',','.') }}</span></div>
    @foreach($m->modifierGroups as $mg)
    @php $g = $mg->modifierGroup; @endphp
    @if($g && $g->active)
    <div class="mods"><strong>{{ $g->name }}</strong>{{ $g->required ? ' (wajib)' : '' }}<br>
        @foreach($g->options->where('active', true) as $o)
        <label style="display:block;font-size:13px;margin:2px 0"><input class="qmod" type="{{ $g->selection_type === 'multiple' ? 'checkbox' : 'radio' }}" name="mod_{{ $m->id }}_{{ $g->id }}" value="{{ $o->id }}" data-mid="{{ $m->id }}" data-delta="{{ $o->price_delta }}"> {{ $o->name }}{{ $o->price_delta > 0 ? ' (+Rp '.number_format($o->price_delta,0,',','.').')' : '' }}</label>
        @endforeach
    </div>
    @endif
    @endforeach
    <div class="qty"><button type="button" onclick="ch({{ $m->id }},-1)">−</button><input id="q{{ $m->id }}" value="0" inputmode="numeric" readonly><button type="button" onclick="ch({{ $m->id }},1)">+</button></div>
    <input class="note" id="n{{ $m->id }}" placeholder="Catatan (mis. es sedikit)" maxlength="200">
</div>
@endforeach
</main>
<footer><div class="row" style="display:block">
    <input class="buyer" id="buyer" placeholder="Nama (opsional)" maxlength="100">
    <button id="cartBtn" onclick="send()">Pesan (0)</button>
    <div style="display:flex;gap:8px;margin-top:8px">
        <button onclick="call('waiter')" style="flex:1;border:1px solid #0f766e;background:#fff;color:#0f766e;border-radius:10px;padding:10px;font-size:14px;font-weight:700">🔔 Panggil pelayan</button>
        <button onclick="call('bill')" style="flex:1;border:1px solid #0f766e;background:#fff;color:#0f766e;border-radius:10px;padding:10px;font-size:14px;font-weight:700">🧾 Minta bill</button>
    </div>
</div></footer>
<script>
function ch(id,d){var e=document.getElementById('q'+id);e.value=Math.max(0,Math.min(20,parseInt(e.value||'0')+d));sum();}
function sum(){var t=0,n=0;document.querySelectorAll('[data-item]').forEach(function(c){var q=parseInt(document.getElementById('q'+c.dataset.item).value||'0');n+=q;t+=q*parseFloat(c.dataset.price);});document.querySelectorAll('.qmod:checked').forEach(function(el){var q=parseInt(document.getElementById('q'+el.getAttribute('data-mid')).value||'0');t+=q*parseFloat(el.getAttribute('data-delta')||'0');});document.getElementById('cartBtn').textContent='Pesan ('+n+') • Rp '+t.toLocaleString('id-ID');}
function call(type){
    fetch({{ json_encode(url('/qr/'.$outlet->code.'/call')) }},{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({call_type:type,table_code:'{{ $table?->code }}',customer_name:document.getElementById('buyer').value||null})})
    .then(function(r){return r.json().then(function(j){return {ok:r.ok,j:j};});})
    .then(function(x){alert((x.j&&x.j.message)||'Gagal. Coba lagi.');})
    .catch(function(){alert('Jaringan bermasalah. Coba lagi.');});
}
function send(){
    var items=[];document.querySelectorAll('[data-item]').forEach(function(c){
        var id=c.dataset.item;
        var q=parseInt(document.getElementById('q'+id).value||'0');
        if(q>0){
            var mods=[];
            document.querySelectorAll('input[data-mid="'+id+'"]:checked').forEach(function(el){mods.push({modifier_option_id:parseInt(el.value),quantity:1});});
            items.push({product_id:parseInt(id),quantity:q,item_notes:document.getElementById('n'+id).value||null,modifiers:mods});
        }
    });
    if(!items.length){alert('Pilih menu dulu.');return;}
    fetch({{ json_encode(url('/qr/'.$outlet->code.'/order')) }},{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({customer_name:document.getElementById('buyer').value||null,table_code:'{{ $table?->code }}',items:items})})
    .then(function(r){return r.json().then(function(j){return {ok:r.ok,j:j};});})
    .then(function(x){if(x.ok&&x.j.redirect){window.location=x.j.redirect;}else{var msg=(x.j&&x.j.message)||'Gagal memesan. Coba lagi.';if(x.j&&x.j.rejected){msg+='\n'+x.j.rejected.map(function(r){return '• Item '+(r.index+1)+': '+r.reason;}).join('\n');}alert(msg);}})
    .catch(function(){alert('Jaringan bermasalah. Coba lagi.');});
}
sum();
document.querySelectorAll('.qmod').forEach(function(el){el.addEventListener('change',sum);});
</script>
</body>
</html>
