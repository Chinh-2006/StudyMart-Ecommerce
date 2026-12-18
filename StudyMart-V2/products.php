<?php
require_once __DIR__.'/config/db.php';
$categories=$pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
require __DIR__.'/includes/header.php';
?>
<div class="breadcrumb"><a href="<?= sm_url('index.php') ?>">Trang chủ</a> / Sản phẩm</div><div class="catalog-heading"><h1>Tất cả sản phẩm</h1><p>Chọn những món đồ phù hợp với nhu cầu học tập của bạn.</p></div>
<div class="catalog-layout"><aside class="catalog-sidebar"><h3>Danh mục</h3><form id="filter-form">
<label class="category-option"><input type="radio" name="category_id" value="" checked> Tất cả sản phẩm</label>
<?php foreach($categories as $cat):?><label class="category-option"><input type="radio" name="category_id" value="<?= (int)$cat['id'] ?>"> <?= e($cat['name']) ?></label><?php endforeach;?>
<hr><h3>Khoảng giá (đ)</h3><div class="range-inputs"><input type="number" name="min_price" min="0" step="1000" class="form-control" placeholder="Từ" aria-label="Giá thấp nhất"><input type="number" name="max_price" min="0" step="1000" class="form-control" placeholder="Đến" aria-label="Giá cao nhất"></div><button class="btn btn-primary btn-sm" type="submit">Áp dụng</button><button class="btn btn-link btn-sm" type="reset">Xóa lọc</button></form></aside>
<section><div class="catalog-toolbar"><form id="search-form" role="search"><input id="search-input" class="form-control" type="search" placeholder="Tìm kiếm sản phẩm..." aria-label="Tìm kiếm sản phẩm"><button class="btn btn-primary">Tìm</button></form><select id="sort" class="form-select" aria-label="Sắp xếp"><option value="new">Mới nhất</option><option value="price_asc">Giá tăng dần</option><option value="price_desc">Giá giảm dần</option><option value="name">Tên A–Z</option></select><span id="product-count" aria-live="polite"></span></div>
<div id="product-list" class="product-grid catalog-grid" aria-live="polite"></div><div class="pagination"><button id="prev" class="btn btn-outline-primary btn-sm">← Trước</button><span id="page-label"></span><button id="next" class="btn btn-outline-primary btn-sm">Sau →</button></div></section></div>
<script>
const list=document.querySelector('#product-list'),count=document.querySelector('#product-count'),search=document.querySelector('#search-input'),form=document.querySelector('#filter-form'),sort=document.querySelector('#sort'),prev=document.querySelector('#prev'),next=document.querySelector('#next'),pageLabel=document.querySelector('#page-label');
const incoming=new URLSearchParams(location.search);search.value=incoming.get('q')||'';
for(const radio of form.querySelectorAll('[name=category_id]'))if(radio.value===(incoming.get('category_id')||''))radio.checked=true;
for(const key of ['min_price','max_price'])form.elements[key].value=incoming.get(key)||'';
if([...sort.options].some(o=>o.value===incoming.get('sort')))sort.value=incoming.get('sort');
const url=<?= json_encode(sm_url('api_products.php')) ?>,detail=<?= json_encode(sm_url('product_detail.php')) ?>,add=<?= json_encode(sm_url('cart/add.php')) ?>,placeholder=<?= json_encode(sm_url('assets/product-placeholder.png')) ?>,csrf=<?= json_encode(csrf_token()) ?>;
const esc=x=>String(x??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let request,timer,page=1,pages=1;
async function load(wanted=1){
 if(request)request.abort();const ctrl=new AbortController();request=ctrl;
 const params=new URLSearchParams(new FormData(form));params.set('q',search.value.trim());params.set('sort',sort.value);params.set('page',wanted);
 if(params.get('min_price')&&params.get('max_price')&&Number(params.get('min_price'))>Number(params.get('max_price'))){list.innerHTML='<div class="alert alert-warning">Giá thấp nhất phải nhỏ hơn hoặc bằng giá cao nhất.</div>';return;}
 list.innerHTML='<p>Đang tải sản phẩm...</p>';prev.disabled=next.disabled=true;
 try{const res=await fetch(url+'?'+params,{signal:ctrl.signal});if(!res.ok)throw Error();const data=await res.json();if(ctrl.signal.aborted)return;page=data.page;pages=data.pages;count.textContent=data.total+' sản phẩm';pageLabel.textContent='Trang '+page+' / '+pages;prev.disabled=page<=1;next.disabled=page>=pages;
 list.innerHTML=data.products.length?data.products.map(p=>{const id=Number(p.id),stock=Number(p.stock);return `<article class="product-card"><a class="product-photo" href="${detail}?id=${id}"><img src="${esc(p.image)}" alt="${esc(p.name)}"></a><div class="product-info"><span class="stock ${stock>0?'in-stock':'out-stock'}">${stock>0?'Còn hàng':'Hết hàng'}</span><a class="product-name" href="${detail}?id=${id}">${esc(p.name)}</a><div class="price-row"><strong>${Number(p.price).toLocaleString('vi-VN')}₫</strong><form action="${add}" method="post"><input type="hidden" name="_csrf" value="${csrf}"><input name="product_id" type="hidden" value="${id}"><button class="add-button" aria-label="Thêm vào giỏ" ${stock<=0?'disabled':''}>+</button></form></div></div></article>`;}).join(''):'<div class="alert alert-info">Không tìm thấy sản phẩm phù hợp.</div>';
 list.querySelectorAll('img').forEach(img=>img.addEventListener('error',()=>img.src=placeholder,{once:true}));
 }catch(err){if(err.name!=='AbortError'){list.innerHTML='<div class="alert alert-danger">Không thể tải sản phẩm. Vui lòng thử lại.</div>';count.textContent='';pageLabel.textContent='';}}
}
form.addEventListener('submit',e=>{e.preventDefault();load()});form.addEventListener('change',e=>{if(e.target.type==='radio')load()});form.addEventListener('reset',()=>setTimeout(()=>load(),0));document.querySelector('#search-form').addEventListener('submit',e=>{e.preventDefault();load()});search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>load(),250)});sort.addEventListener('change',()=>load());prev.addEventListener('click',()=>load(page-1));next.addEventListener('click',()=>load(page+1));load();
</script>
<?php require __DIR__.'/includes/footer.php';?>
