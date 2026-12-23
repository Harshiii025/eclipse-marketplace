<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Models/Category.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
$seller=SellerMiddleware::handle();$id=(int)($_GET['id'] ?? 0);$all=(new Product())->getAllForSeller((int)$seller['id']);$product=null;
foreach($all as $item){if((int)$item['id']===$id){$product=$item;break;}}
if(!$product){http_response_code(404);exit('Product not found.');}
$categories=(new Category())->getAll();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired.');}
 try{
  $image=$product['image'];
  if(!empty($_FILES['image']['name'])){
   if($_FILES['image']['error']!==UPLOAD_ERR_OK||$_FILES['image']['size']>3*1024*1024)throw new RuntimeException('Image upload failed or exceeds 3 MB.');
   $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
   if(!isset($types[$mime]))throw new RuntimeException('Use JPG, PNG or WebP.');
   $dir=__DIR__.'/../assets/images/products';$file='seller-'.$seller['id'].'-'.bin2hex(random_bytes(8)).'.'.$types[$mime];
   if(!move_uploaded_file($_FILES['image']['tmp_name'],$dir.'/'.$file))throw new RuntimeException('Could not save image.');
   $image='assets/images/products/'.$file;
  }
  $data=$_POST;$data['slug']=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($_POST['slug'] ?? '')),'-');$data['image']=$image;
  (new Product())->updateForSeller((int)$seller['id'],$id,$data);header('Location: products.php');exit;
 }catch(Throwable $e){$error=$e->getMessage();}
}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit product | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>Edit product</h1><p><a href="products.php">← My products</a></p><?php if($error):?><p><?=htmlspecialchars($error);?></p><?php endif;?><form method="POST" enctype="multipart/form-data"><?=Csrf::field();?>
<p><label>Name</label><input name="name" required value="<?=htmlspecialchars($product['name']);?>"></p><p><label>Slug</label><input name="slug" required value="<?=htmlspecialchars($product['slug']);?>"></p><p><label>Description</label><textarea name="description" rows="4"><?=htmlspecialchars($product['description'] ?? '');?></textarea></p><p><label>Price</label><input type="number" name="price" step=".01" min="1" required value="<?=htmlspecialchars($product['price']);?>"></p><p><label>Compare price</label><input type="number" name="compare_price" step=".01" min="0" value="<?=htmlspecialchars($product['compare_price'] ?? '');?>"></p><p><label>Category</label><select name="category_id" required><?php foreach($categories as $c):?><option value="<?=(int)$c['id'];?>" <?=$product['category_id']==$c['id']?'selected':'';?>><?=htmlspecialchars($c['name']);?></option><?php endforeach;?></select></p><p><label>Replace image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></p><p><label>Stock</label><input type="number" name="stock" min="0" value="<?=(int)$product['stock'];?>"></p><button>Save changes</button></form></body></html>