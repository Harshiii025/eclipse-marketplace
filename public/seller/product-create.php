<?php
require_once __DIR__ . '/../../app/Middleware/SellerMiddleware.php';
require_once __DIR__ . '/../../app/Models/Product.php';
require_once __DIR__ . '/../../app/Models/Category.php';
require_once __DIR__ . '/../../app/Helpers/Csrf.php';
$seller=SellerMiddleware::handle();
$categories=(new Category())->getAll();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Csrf::verify($_POST['_csrf'] ?? null)){http_response_code(419);exit('Session expired.');}
 try{
  $name=trim($_POST['name'] ?? '');
  $slug=strtolower(trim($_POST['slug'] ?? ''));
  $slug=trim(preg_replace('/[^a-z0-9]+/','-',$slug),'-');
  $price=(float)($_POST['price'] ?? 0);$stock=(int)($_POST['stock'] ?? 0);
  $category=(int)($_POST['category_id'] ?? 0);
  if($name===''||$slug===''||$price<=0||$stock<0||$category<=0)throw new InvalidArgumentException('Complete all required fields with valid values.');
  $image=null;
  if(!empty($_FILES['image']['name'])){
   if($_FILES['image']['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Image upload failed.');
   if($_FILES['image']['size']>3*1024*1024)throw new RuntimeException('Image must be smaller than 3 MB.');
   $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
   $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
   if(!isset($extensions[$mime]))throw new RuntimeException('Upload a JPG, PNG or WebP image.');
   $directory=__DIR__.'/../assets/images/products';
   if(!is_dir($directory)&&!mkdir($directory,0755,true))throw new RuntimeException('Could not create image directory.');
   $filename='seller-'.$seller['id'].'-'.bin2hex(random_bytes(8)).'.'.$extensions[$mime];
   if(!move_uploaded_file($_FILES['image']['tmp_name'],$directory.'/'.$filename))throw new RuntimeException('Could not save product image.');
   $image='assets/images/products/'.$filename;
  }
  (new Product())->createForSeller((int)$seller['id'],['name'=>$name,'slug'=>$slug,'description'=>$_POST['description'] ?? '','price'=>$price,'compare_price'=>$_POST['compare_price'] ?? '','image'=>$image,'category_id'=>$category,'stock'=>$stock]);
  header('Location: products.php?submitted=1');exit;
 }catch(Throwable $e){$error=$e->getMessage();}
}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Add product | ECLIPSE</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><h1>Add product</h1><p><a href="products.php">← My products</a></p><?php if($error):?><p><?=htmlspecialchars($error);?></p><?php endif;?>
<form method="POST" enctype="multipart/form-data"><?=Csrf::field();?>
<p><label>Product name</label><input name="name" required maxlength="180"></p><p><label>Slug</label><input name="slug" required maxlength="200"></p><p><label>Description</label><textarea name="description" rows="4"></textarea></p>
<p><label>Price (₹)</label><input type="number" name="price" min="1" step=".01" required></p><p><label>Compare price (₹)</label><input type="number" name="compare_price" min="0" step=".01"></p>
<p><label>Category</label><select name="category_id" required><option value="">Choose category</option><?php foreach($categories as $c):?><option value="<?=(int)$c['id'];?>"><?=htmlspecialchars($c['name']);?></option><?php endforeach;?></select></p>
<p><label>Product image (JPG, PNG, WebP · max 3 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></p><p><label>Stock</label><input type="number" name="stock" min="0" value="1" required></p>
<button type="submit">Submit product for review</button></form><p>New seller products are saved as inactive until an administrator approves them.</p></body></html>
