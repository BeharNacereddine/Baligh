<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang=initLang(); $isRTL=$lang==='ar'; $dir=$isRTL?'rtl':'ltr';
$me=currentUser();

$reports=db()->query("SELECT r.id,r.title,r.category,r.wilaya,r.commune,r.status,r.votes,r.ref_num,r.lat,r.lng FROM reports r WHERE r.lat IS NOT NULL AND r.lat!=0 ORDER BY r.created_at DESC")->fetchAll();

$catData=['road'=>['icon'=>'🛣️','color'=>'#FF6B35'],'lighting'=>['icon'=>'💡','color'=>'#F5A623'],'waste'=>['icon'=>'🗑️','color'=>'#4CAF50'],'water'=>['icon'=>'💧','color'=>'#2196F3'],'other'=>['icon'=>'📋','color'=>'#9C27B0']];
$statusColors=['pending'=>'#F59E0B','processing'=>'#3B82F6','resolved'=>'#10B981'];
$statusLabels=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved']];

$mapData=array_map(fn($r)=>[
    'id'=>$r['id'],'title'=>$r['title'],'category'=>$r['category'],
    'icon'=>$catData[$r['category']]['icon']??'📋',
    'stColor'=>$statusColors[$r['status']]??'#888',
    'stLabel'=>$statusLabels[$r['status']][$lang]??$r['status'],
    'wilaya'=>$r['wilaya'],'commune'=>$r['commune'],
    'status'=>$r['status'],'votes'=>(int)$r['votes'],
    'ref_num'=>$r['ref_num'],'lat'=>(float)$r['lat'],'lng'=>(float)$r['lng'],
],$reports);

$pageTitle=$lang==='fr'?'Carte des signalements':($lang==='en'?'Reports Map':'خريطة البلاغات');
require_once 'header.php';
?>
<div class="py-4">
<div class="container-fluid px-3 px-lg-4">

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h1 class="fw-800 mb-1" style="font-size:22px;">🗺️ <?=h($pageTitle)?></h1>
      <p class="text-muted small mb-0"><strong><?=count($reports)?></strong> <?=$lang==='fr'?'signalements localisés':($lang==='en'?'located reports':'بلاغ بموقع محدد')?></p>
    </div>
    <!-- Legend -->
    <div class="d-flex gap-2 flex-wrap">
      <?php foreach(['pending'=>'#F59E0B','processing'=>'#3B82F6','resolved'=>'#10B981'] as $s=>$col): ?>
      <span class="badge rounded-pill px-3 py-2 d-flex align-items-center gap-1" style="background:<?=$col?>18;color:<?=$col?>;border:1px solid <?=$col?>30;font-size:12px;">
        <span style="width:8px;height:8px;border-radius:50%;background:<?=$col?>;display:inline-block;"></span>
        <?=$statusLabels[$s][$lang]?>
      </span>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Filter bar -->
  <div class="card border-0 shadow-sm mb-3 card-flat" style="border-radius:12px!important;">
    <div class="card-body py-2 px-3">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <span class="text-muted small fw-semibold"><?=$lang==='fr'?'Filtrer:':($lang==='en'?'Filter:':'تصفية:')?></span>
        <button class="btn btn-sm btn-primary" id="fAll" onclick="filterMap('all',this)">
          <?=$lang==='fr'?'Tous':($lang==='en'?'All':'الكل')?>
        </button>
        <?php foreach(['pending','processing','resolved'] as $s): ?>
        <button class="btn btn-sm btn-outline-secondary" id="f_<?=$s?>" onclick="filterMap('<?=$s?>',this)">
          <?=$statusLabels[$s][$lang]?>
        </button>
        <?php endforeach; ?>
        <span class="ms-auto text-muted small" id="mapCount"><?=count($reports)?> <?=$lang==='fr'?'signalements':($lang==='en'?'reports':'بلاغ')?></span>
      </div>
    </div>
  </div>

  <!-- Map -->
  <div class="card border-0 shadow-sm" style="border-radius:14px!important;overflow:hidden;">
    <div id="map-all" style="height:calc(100vh - 280px);min-height:420px;"></div>
    <div class="px-4 py-2 border-top d-flex align-items-center gap-3" style="background:#F7F9FC;">
      <span class="text-muted small" id="mapCountBar"><?=count($reports)?> <?=$lang==='fr'?'signalements':($lang==='en'?'reports':'بلاغ')?></span>
      <button class="btn btn-sm btn-outline-primary ms-auto" onclick="resetMapView()">
        <i class="bi bi-compass me-1"></i><?=$lang==='fr'?'Réinitialiser':($lang==='en'?'Reset':'إعادة')?>
      </button>
    </div>
  </div>

</div>
</div>

<script>
const _mapReports = <?=json_encode($mapData,JSON_UNESCAPED_UNICODE)?>;
const _detailLabel = '<?=$lang==="fr"?"Voir détails":($lang==="en"?"View details":"عرض التفاصيل")?>';
const _repLabel    = '<?=$lang==="fr"?"signalements":($lang==="en"?"reports":"بلاغ")?>';

var _theMap, _cluster, _currentStatus='all';

document.addEventListener('DOMContentLoaded', function(){
  _theMap = L.map('map-all').setView([36.2,2.5],6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
    attribution:'© <a href="https://openstreetmap.org">OpenStreetMap</a>',maxZoom:19
  }).addTo(_theMap);
  _buildCluster();
});

function _buildCluster(){
  if(_cluster) _theMap.removeLayer(_cluster);
  _cluster = L.markerClusterGroup({
    maxClusterRadius:60, spiderfyOnMaxZoom:true, showCoverageOnHover:false,
    iconCreateFunction:function(c){
      var n=c.getChildCount(), sz=n<10?36:n<50?42:48;
      return L.divIcon({html:'<div style="background:#1C6EF2;color:white;width:'+sz+'px;height:'+sz+'px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;border:3px solid white;box-shadow:0 4px 12px rgba(28,110,242,.4);">'+n+'</div>',iconSize:[sz,sz],iconAnchor:[sz/2,sz/2],className:''});
    }
  });
  var shown=0;
  _mapReports.forEach(function(r){
    if(_currentStatus!=='all'&&r.status!==_currentStatus) return;
    var icon=L.divIcon({html:'<div style="background:'+r.stColor+';width:38px;height:38px;border-radius:50%;border:3px solid white;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 3px 10px rgba(0,0,0,.25);">'+r.icon+'</div>',iconSize:[38,38],iconAnchor:[19,19],className:''});
    var popup='<div style="font-family:inherit;min-width:190px;padding:4px 0;">'+
      '<div style="font-weight:700;font-size:14px;margin-bottom:5px;">'+r.title+'</div>'+
      '<div style="font-size:12px;color:#666;margin-bottom:5px;">📍 '+r.wilaya+' – '+r.commune+'</div>'+
      '<div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;"><span style="width:9px;height:9px;border-radius:50%;background:'+r.stColor+';display:inline-block;"></span><span style="font-size:12px;color:'+r.stColor+';font-weight:600;">'+r.stLabel+'</span><span style="font-size:11px;color:#aaa;margin-inline-start:auto;">👍 '+r.votes+'</span></div>'+
      (r.ref_num?'<div style="font-size:10px;font-family:monospace;color:#94A3B8;margin-bottom:8px;">#'+r.ref_num+'</div>':'')+
      '<a href="report_detail.php?id='+r.id+'&lang='+APP_LANG+'" style="display:inline-block;background:#1C6EF2;color:white;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;">'+_detailLabel+' →</a></div>';
    _cluster.addLayer(L.marker([r.lat,r.lng],{icon:icon}).bindPopup(popup));
    shown++;
  });
  _theMap.addLayer(_cluster);
  document.getElementById('mapCount').textContent=shown+' '+_repLabel;
  document.getElementById('mapCountBar').textContent=shown+' '+_repLabel;
}

function filterMap(status,btn){
  _currentStatus=status;
  document.querySelectorAll('[id^="f"]').forEach(function(b){b.classList.remove('btn-primary','active');b.classList.add('btn-outline-secondary');});
  btn.classList.add('btn-primary','active'); btn.classList.remove('btn-outline-secondary');
  _buildCluster();
}

function resetMapView(){
  _currentStatus='all';
  document.querySelectorAll('[id^="f"]').forEach(function(b){b.classList.remove('btn-primary');b.classList.add('btn-outline-secondary');});
  document.getElementById('fAll').classList.add('btn-primary'); document.getElementById('fAll').classList.remove('btn-outline-secondary');
  _buildCluster();
  _theMap.setView([36.2,2.5],6);
}
</script>
<?php require_once 'footer.php'; ?>
