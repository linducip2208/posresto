@extends('app.layout')
@section('title','Editor Denah')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="/app/floor-plan">Floor Plan</a></li>
                <li class="breadcrumb-item active" aria-current="page">Editor Denah</li>
            </ol>
        </nav>
        <h1 class="page-title">Editor Denah</h1>
        <p class="page-subtitle">Seret meja ke posisi denah, lalu simpan.</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<form method="POST" action="/app/resto/tables/positions" id="floorForm">@csrf
<div class="card mb-3"><div class="card-body">
    <div id="floorCanvas" style="position:relative;height:480px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;overflow:hidden;touch-action:none">
        @forelse($tables as $t)
        <div class="floor-table badge bg-{{ $t->status === 'available' ? 'success' : 'warning' }}" data-id="{{ $t->id }}" style="position:absolute;left:{{ min($t->pos_x,900) }}px;top:{{ min($t->pos_y,420) }}px;cursor:grab;padding:10px 14px;font-size:14px;user-select:none">{{ $t->name }}</div>
        @empty
        <div class="alert alert-info m-3">Belum ada meja. Tambahkan meja dulu di floor plan.</div>
        @endforelse
    </div>
    <div id="floorInputs"></div>
    <button class="btn btn-primary mt-2" type="submit">Simpan posisi</button>
</div></div>
</form>

<script>
(function(){
var canvas=document.getElementById('floorCanvas'),drag=null,dx=0,dy=0;
function pos(el){return {x:parseInt(el.style.left||'0',10),y:parseInt(el.style.top||'0',10)};}
canvas.querySelectorAll('.floor-table').forEach(function(el){
    el.addEventListener('pointerdown',function(e){drag=el;var p=pos(el);dx=e.clientX-p.x;dy=e.clientY-p.y;el.setPointerCapture(e.pointerId);el.style.cursor='grabbing';});
    el.addEventListener('pointermove',function(e){if(drag!==el)return;var x=Math.max(0,Math.min(940,parseInt(el.style.left||'0',10)+(e.movementX||0)));var y=Math.max(0,Math.min(420,parseInt(el.style.top||'0',10)+(e.movementY||0)));el.style.left=x+'px';el.style.top=y+'px';});
    el.addEventListener('pointerup',function(){drag=null;el.style.cursor='grab';});
});
document.getElementById('floorForm').addEventListener('submit',function(){
    var box=document.getElementById('floorInputs');box.innerHTML='';
    canvas.querySelectorAll('.floor-table').forEach(function(el,i){
        var p=pos(el);
        box.innerHTML+='<input type="hidden" name="tables['+i+'][id]" value="'+el.getAttribute('data-id')+'">'
            +'<input type="hidden" name="tables['+i+'][pos_x]" value="'+Math.max(0,p.x)+'">'
            +'<input type="hidden" name="tables['+i+'][pos_y]" value="'+Math.max(0,p.y)+'">';
    });
});
})();
</script>
@endsection
