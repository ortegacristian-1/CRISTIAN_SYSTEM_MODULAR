<?php
require_once dirname(__DIR__, 2) . '/config/app.php'; require_login();
$role=$_SESSION['role']; $page=$_GET['p']??'dashboard'; $error='';
function field(string $name,string $label,string $type='text',bool $required=false,string $value=''):void{echo '<label>'.h($label).'</label><input name="'.h($name).'" type="'.h($type).'" value="'.h($value).'" '.($required?'required':'').'>';}
function valid_name(string $value):bool{return (bool)preg_match("/^[\p{L}\p{M}]+(?:[ \'\x{2019}.-][\p{L}\p{M}]+)*$/u",trim($value));}
function table(PDO $pdo,string $sql,array $args=[]):array{$s=$pdo->prepare($sql);$s->execute($args);return $s->fetchAll();}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$a=$_POST['action']??'';
 if($a==='change_password'){$old=$_POST['old_password']??'';$new=$_POST['new_password']??'';if(strlen($new)<8)throw new Exception('La nueva contraseña debe tener al menos 8 caracteres.');$st=$pdo->prepare('SELECT password FROM users WHERE id=?');$st->execute([$_SESSION['user_id']]);$u=$st->fetch();if(!$u||!password_verify($old,$u['password']))throw new Exception('La contraseña actual no es correcta.');$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['user_id']]);audit($pdo,'PASSWORD_CHANGE','users',(int)$_SESSION['user_id'],'Cambio de contraseña');flash('Contraseña actualizada.');go('?p=profile');}
 if($a==='product_save'){
    require_role(['admin','supervisor']);
    $id = (int)($_POST['id'] ?? 0);
    $sku = trim($_POST['sku'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryRaw = trim((string)($_POST['category_id'] ?? ''));
    $supplierRaw = trim((string)($_POST['supplier_id'] ?? ''));
    $costRaw = trim((string)($_POST['cost'] ?? ''));
    $priceRaw = trim((string)($_POST['price'] ?? ''));
    $stockRaw = trim((string)($_POST['stock'] ?? ''));
    $minStockRaw = trim((string)($_POST['min_stock'] ?? ''));

    if ($sku === '' || $name === '') throw new Exception('El código SKU y el nombre del producto son obligatorios.');
    if (!preg_match('/^[A-Za-z0-9_-]{2,40}$/', $sku)) throw new Exception('El SKU debe tener entre 2 y 40 caracteres y solo puede contener letras, números, guion o guion bajo.');
    if (!valid_name($name)) throw new Exception('El nombre del producto solo puede contener letras y espacios (se permite guion, apóstrofo y punto); no se permiten números.');
    if (mb_strlen($name) > 150) throw new Exception('El nombre del producto no debe superar 150 caracteres.');
    if (mb_strlen($description) > 1000) throw new Exception('La descripción no debe superar 1000 caracteres.');
    if (!preg_match('/^\d+(?:[.,]\d{1,2})?$/', $costRaw) || !preg_match('/^\d+(?:[.,]\d{1,2})?$/', $priceRaw)) throw new Exception('El costo y el precio deben ser números válidos con máximo dos decimales.');
    if (!preg_match('/^\d+$/', $stockRaw) || !preg_match('/^\d+$/', $minStockRaw)) throw new Exception('El stock y el stock mínimo deben ser números enteros no negativos.');
    $cost = (float)str_replace(',', '.', $costRaw);
    $price = (float)str_replace(',', '.', $priceRaw);
    $stock = (int)$stockRaw;
    $minStock = (int)$minStockRaw;
    if ($price <= 0) throw new Exception('El precio de venta debe ser mayor que cero.');
    if ($cost < 0 || $stock < 0 || $minStock < 0) throw new Exception('No se permiten valores negativos.');
    if ($categoryRaw !== '' && (!ctype_digit($categoryRaw) || (int)$categoryRaw < 1)) throw new Exception('La categoría seleccionada no es válida.');
    if ($supplierRaw !== '' && (!ctype_digit($supplierRaw) || (int)$supplierRaw < 1)) throw new Exception('El proveedor seleccionado no es válido.');
    $categoryId = $categoryRaw === '' ? null : (int)$categoryRaw;
    $supplierId = $supplierRaw === '' ? null : (int)$supplierRaw;
    if ($categoryId !== null) { $check=$pdo->prepare('SELECT id FROM categories WHERE id=?'); $check->execute([$categoryId]); if (!$check->fetchColumn()) throw new Exception('La categoría seleccionada no existe.'); }
    if ($supplierId !== null) { $check=$pdo->prepare('SELECT id FROM suppliers WHERE id=?'); $check->execute([$supplierId]); if (!$check->fetchColumn()) throw new Exception('El proveedor seleccionado no existe.'); }
    $check=$pdo->prepare('SELECT id FROM products WHERE sku=? AND id<>? LIMIT 1');
    $check->execute([$sku,$id]);
    if ($check->fetchColumn()) throw new Exception('Ya existe un producto registrado con ese código SKU.');
    $d=[$sku,$name,$description,$categoryId,$supplierId,$cost,$price,$stock,$minStock];
    if ($id) {
        $check=$pdo->prepare('SELECT id FROM products WHERE id=?'); $check->execute([$id]);
        if (!$check->fetchColumn()) throw new Exception('El producto que intentas editar no existe.');
        $st=$pdo->prepare('UPDATE products SET sku=?,name=?,description=?,category_id=?,supplier_id=?,cost=?,price=?,stock=?,min_stock=? WHERE id=?');
        $st->execute([...$d,$id]);
        audit($pdo,'UPDATE','products',$id,'Producto actualizado');
    } else {
        $st=$pdo->prepare('INSERT INTO products(sku,name,description,category_id,supplier_id,cost,price,stock,min_stock) VALUES(?,?,?,?,?,?,?,?,?)');
        $st->execute($d); $id=(int)$pdo->lastInsertId();
        audit($pdo,'CREATE','products',$id,'Producto creado');
    }
    flash('Producto guardado correctamente.'); go('?p=products');
 }
 if($a==='simple_save'){
    require_role(['admin','supervisor']);
    $entity = $_POST['entity'] ?? '';
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    if ($id === false || $id < 0) throw new Exception('Identificador inválido.');
    $map = [
        'customers' => ['name','document','phone','email','address'],
        'suppliers' => ['name','contact','phone','email','address'],
        'categories' => ['name','description']
    ];
    if (!isset($map[$entity])) throw new Exception('Entidad no válida.');
    $cols = $map[$entity]; $vals = [];
    foreach ($cols as $c) $vals[] = trim((string)($_POST[$c] ?? ''));
    $data = array_combine($cols, $vals);
    if ($data['name'] === '') throw new Exception('El nombre es obligatorio.');
    if (!valid_name($data['name'])) throw new Exception('El nombre solo puede contener letras y espacios; no se permiten números ni símbolos.');
    if (mb_strlen($data['name']) > 150) throw new Exception('El nombre no debe superar 150 caracteres.');

    if ($entity === 'customers') {
        $document=$data['document']; $phone=$data['phone']; $email=$data['email'];
        if ($document !== '' && !preg_match('/^[0-9]{5,20}$/', $document)) throw new Exception('El documento debe contener entre 5 y 20 números.');
        if ($phone !== '' && !preg_match('/^[0-9]{7,15}$/', $phone)) throw new Exception('El teléfono debe contener entre 7 y 15 números.');
        if ($email === '') throw new Exception('El correo electrónico es obligatorio.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Ingrese un correo electrónico válido.');
        $domain=substr(strrchr($email,'@'),1);
        if (!$domain || !preg_match('/^[A-Za-z0-9.-]+\.com$/i',$domain)) throw new Exception('El correo electrónico debe terminar obligatoriamente en .com.');
        if (mb_strlen($email)>254) throw new Exception('El correo no debe superar 254 caracteres.');
        if ($document !== '') { $q=$pdo->prepare('SELECT id FROM customers WHERE document=? AND id<>? LIMIT 1'); $q->execute([$document,$id]); if($q->fetchColumn()) throw new Exception('Ya existe un cliente con ese documento.'); }
        $q=$pdo->prepare('SELECT id FROM customers WHERE email=? AND id<>? LIMIT 1'); $q->execute([$email,$id]); if($q->fetchColumn()) throw new Exception('Ya existe un cliente con ese correo.');
        if (mb_strlen($data['address'])>255) throw new Exception('La dirección no debe superar 255 caracteres.');
    } elseif ($entity === 'suppliers') {
        if ($data['contact'] !== '' && !valid_name($data['contact'])) throw new Exception('El nombre del contacto solo puede contener letras y espacios; no se permiten números.');
        if ($data['phone'] !== '' && !preg_match('/^[0-9]{7,15}$/',$data['phone'])) throw new Exception('El teléfono del proveedor debe contener entre 7 y 15 números.');
        if ($data['email'] !== '' && (!filter_var($data['email'],FILTER_VALIDATE_EMAIL) || mb_strlen($data['email'])>254)) throw new Exception('Ingrese un correo válido para el proveedor.');
        if (mb_strlen($data['contact'])>150 || mb_strlen($data['address'])>255) throw new Exception('El contacto o la dirección superan la longitud permitida.');
    } elseif ($entity === 'categories') {
        if (mb_strlen($data['name'])>100) throw new Exception('El nombre de la categoría no debe superar 100 caracteres.');
        if (mb_strlen($data['description'])>500) throw new Exception('La descripción no debe superar 500 caracteres.');
    }
    // Evitar nombres de categoría duplicados.
    if ($entity === 'categories') { $q=$pdo->prepare('SELECT id FROM categories WHERE name=? AND id<>? LIMIT 1'); $q->execute([$data['name'],$id]); if($q->fetchColumn()) throw new Exception('Ya existe una categoría con ese nombre.'); }
    if ($id > 0) {
        $q=$pdo->prepare("SELECT id FROM $entity WHERE id=?"); $q->execute([$id]); if(!$q->fetchColumn()) throw new Exception('El registro que intentas editar no existe.');
        $set=implode(',',array_map(fn($c)=>"$c=?",$cols)); $pdo->prepare("UPDATE $entity SET $set WHERE id=?")->execute([...$vals,$id]);
    } else {
        $sql="INSERT INTO $entity (".implode(',',$cols).") VALUES (".implode(',',array_fill(0,count($cols),'?')).")";
        $pdo->prepare($sql)->execute($vals); $id=(int)$pdo->lastInsertId();
    }
    audit($pdo,'SAVE',$entity,$id,'Registro guardado'); flash('Registro guardado correctamente.'); go('?p='.$entity);
}
if($a==='user_save'){
    require_role(['admin']);
    $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT); if($id===false||$id<0) throw new Exception('Identificador de usuario inválido.');
    $name=trim((string)($_POST['full_name']??'')); $username=trim((string)($_POST['username']??'')); $password=(string)($_POST['password']??''); $roleNew=$_POST['role']??'';
    if($name===''||mb_strlen($name)>150) throw new Exception('El nombre completo es obligatorio y no debe superar 150 caracteres.');
    if(!valid_name($name)) throw new Exception('El nombre completo solo puede contener letras y espacios; no se permiten números ni símbolos.');
    if(!preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username)) throw new Exception('El usuario debe tener entre 3 y 40 caracteres: letras, números, punto, guion o guion bajo.');
    if(!in_array($roleNew,['admin','supervisor','vendedor'],true)) throw new Exception('Rol inválido.');
    $q=$pdo->prepare('SELECT id FROM users WHERE username=? AND id<>? LIMIT 1'); $q->execute([$username,$id]); if($q->fetchColumn()) throw new Exception('Ese nombre de usuario ya está registrado.');
    if($id){$q=$pdo->prepare('SELECT id FROM users WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn())throw new Exception('El usuario que intentas editar no existe.');
        if($password!==''){if(strlen($password)<8)throw new Exception('La contraseña debe tener al menos 8 caracteres.');$pdo->prepare('UPDATE users SET full_name=?,username=?,role=?,password=? WHERE id=?')->execute([$name,$username,$roleNew,password_hash($password,PASSWORD_DEFAULT),$id]);}
        else $pdo->prepare('UPDATE users SET full_name=?,username=?,role=? WHERE id=?')->execute([$name,$username,$roleNew,$id]);
    }else{if(strlen($password)<8)throw new Exception('La contraseña debe tener al menos 8 caracteres.');$pdo->prepare('INSERT INTO users(full_name,username,role,password) VALUES(?,?,?,?)')->execute([$name,$username,$roleNew,password_hash($password,PASSWORD_DEFAULT)]);$id=(int)$pdo->lastInsertId();}
    audit($pdo,'SAVE','users',$id,'Usuario guardado');flash('Usuario guardado.');go('?p=users');
}
 if($a==='sale'){
    require_role(['admin','supervisor','vendedor']);
    $qtys=$_POST['qty']??[]; if(!is_array($qtys)) throw new Exception('Detalle de venta inválido.');
    $discountRaw=trim((string)($_POST['discount']??'0')); $paidRaw=trim((string)($_POST['paid']??''));
    if(!preg_match('/^\d+(?:[.,]\d{1,2})?$/',$discountRaw)||!preg_match('/^\d+(?:[.,]\d{1,2})?$/',$paidRaw)) throw new Exception('Descuento y monto recibido deben ser números no negativos con máximo dos decimales.');
    $discount=(float)str_replace(',','.',$discountRaw); $paid=(float)str_replace(',','.',$paidRaw);
    $method=$_POST['payment_method']??''; if(!in_array($method,['efectivo','transferencia','tarjeta','qr'],true)) throw new Exception('Método de pago no válido.');
    $customerRaw=trim((string)($_POST['customer_id']??'')); $customer=null;
    if($customerRaw!==''){if(!ctype_digit($customerRaw)||(int)$customerRaw<1)throw new Exception('Cliente no válido.');$customer=(int)$customerRaw;$q=$pdo->prepare('SELECT id FROM customers WHERE id=?');$q->execute([$customer]);if(!$q->fetchColumn())throw new Exception('El cliente seleccionado no existe.');}
    $pdo->beginTransaction(); $items=[]; $subtotal=0.0;
    foreach($qtys as $pid=>$qraw){if(!ctype_digit((string)$pid)||(int)$pid<1)throw new Exception('Identificador de producto inválido.');$qraw=trim((string)$qraw);if(!preg_match('/^\d+$/',$qraw))throw new Exception('Las cantidades de venta deben ser números enteros no negativos.');$q=(int)$qraw;if($q===0)continue;
        $st=$pdo->prepare('SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE');$st->execute([(int)$pid]);$pr=$st->fetch();if(!$pr||$pr['stock']<$q)throw new Exception('Producto inexistente o stock insuficiente: '.($pr['name']??$pid));
        $sub=$q*(float)$pr['price'];$subtotal+=$sub;$items[]=[$pr,$q,$sub];}
    if(!$items)throw new Exception('Agrega al menos un producto con cantidad mayor que cero.');
    if($discount>$subtotal)throw new Exception('El descuento supera el subtotal.');$total=$subtotal-$discount;
    if($paid<$total)throw new Exception('El monto recibido es menor al total.');
    $pdo->prepare('INSERT INTO sales(customer_id,user_id,total,discount,payment_method,paid,change_amount) VALUES(?,?,?,?,?,?,?)')->execute([$customer,$_SESSION['user_id'],$total,$discount,$method,$paid,$paid-$total]);$sid=(int)$pdo->lastInsertId();
    foreach($items as [$pr,$q,$sub]){$pdo->prepare('INSERT INTO sale_items(sale_id,product_id,quantity,unit_price,subtotal) VALUES(?,?,?,?,?)')->execute([$sid,$pr['id'],$q,$pr['price'],$sub]);$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$q,$pr['id']]);$pdo->prepare("INSERT INTO stock_movements(product_id,user_id,type,quantity,before_stock,after_stock,reference) VALUES(?,?,'salida',?,?,?,?)")->execute([$pr['id'],$_SESSION['user_id'],$q,$pr['stock'],$pr['stock']-$q,'Venta #'.$sid]);}
    $pdo->commit();audit($pdo,'CREATE','sales',$sid,'Venta por '.$total);flash('Venta registrada. Cambio: '.money($paid-$total));go('?p=sales');
}
 if($a==='purchase'){
    require_role(['admin','supervisor']); $qtys=$_POST['qty']??[]; if(!is_array($qtys))throw new Exception('Detalle de compra inválido.');
    $supplierRaw=trim((string)($_POST['supplier_id']??''));$supplier=null;
    if($supplierRaw!==''){if(!ctype_digit($supplierRaw)||(int)$supplierRaw<1)throw new Exception('Proveedor no válido.');$supplier=(int)$supplierRaw;$q=$pdo->prepare('SELECT id FROM suppliers WHERE id=?');$q->execute([$supplier]);if(!$q->fetchColumn())throw new Exception('El proveedor seleccionado no existe.');}
    $pdo->beginTransaction();$items=[];$total=0.0;
    foreach($qtys as $pid=>$qraw){if(!ctype_digit((string)$pid)||(int)$pid<1)throw new Exception('Identificador de producto inválido.');$qraw=trim((string)$qraw);if(!preg_match('/^\d+$/',$qraw))throw new Exception('Las cantidades de compra deben ser enteros no negativos.');$q=(int)$qraw;if($q===0)continue;
        $st=$pdo->prepare('SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE');$st->execute([(int)$pid]);$pr=$st->fetch();if(!$pr)throw new Exception('Producto no encontrado o inactivo.');$cost=(float)$pr['cost'];$sub=$cost*$q;$total+=$sub;$items[]=[$pr,$q,$cost,$sub];}
    if(!$items)throw new Exception('Agrega al menos un producto con cantidad mayor que cero.');
    $pdo->prepare('INSERT INTO purchases(supplier_id,user_id,total) VALUES(?,?,?)')->execute([$supplier,$_SESSION['user_id'],$total]);$buy=(int)$pdo->lastInsertId();
    foreach($items as [$pr,$q,$cost,$sub]){$pdo->prepare('INSERT INTO purchase_items(purchase_id,product_id,quantity,cost,subtotal) VALUES(?,?,?,?,?)')->execute([$buy,$pr['id'],$q,$cost,$sub]);$pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$q,$pr['id']]);$pdo->prepare("INSERT INTO stock_movements(product_id,user_id,type,quantity,before_stock,after_stock,reference) VALUES(?,?,'entrada',?,?,?,?)")->execute([$pr['id'],$_SESSION['user_id'],$q,$pr['stock'],$pr['stock']+$q,'Compra #'.$buy]);}
    $pdo->commit();audit($pdo,'CREATE','purchases',$buy,'Compra por '.$total);flash('Compra registrada e inventario actualizado.');go('?p=purchases');
}
 if($a==='adjust'){
    require_role(['admin','supervisor']);$pidRaw=trim((string)($_POST['product_id']??''));$deltaRaw=trim((string)($_POST['quantity']??''));$notes=trim((string)($_POST['notes']??''));
    if(!ctype_digit($pidRaw)||(int)$pidRaw<1)throw new Exception('Selecciona un producto válido.');
    if(!preg_match('/^-?\d+$/',$deltaRaw))throw new Exception('La cantidad del ajuste debe ser un número entero; usa negativo para salida.');
    $pid=(int)$pidRaw;$delta=(int)$deltaRaw;if($delta===0)throw new Exception('La cantidad no puede ser cero.');if($delta===PHP_INT_MIN)throw new Exception('Cantidad de ajuste fuera de rango.');
    if($notes===''||mb_strlen($notes)>255)throw new Exception('El motivo del ajuste es obligatorio y no debe superar 255 caracteres.');
    $pdo->beginTransaction();$st=$pdo->prepare('SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE');$st->execute([$pid]);$pr=$st->fetch();if(!$pr)throw new Exception('Producto no encontrado o inactivo.');$after=(int)$pr['stock']+$delta;if($after<0)throw new Exception('El ajuste dejaría el stock negativo.');
    $pdo->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$after,$pid]);$pdo->prepare("INSERT INTO stock_movements(product_id,user_id,type,quantity,before_stock,after_stock,notes) VALUES(?,?,'ajuste',?,?,?,?)")->execute([$pid,$_SESSION['user_id'],abs($delta),$pr['stock'],$after,$notes]);$pdo->commit();audit($pdo,'ADJUST','products',$pid,'Ajuste de stock');flash('Inventario ajustado.');go('?p=movements');
}
 if($a==='delete_record'){
    require_role(['admin']);
    $entity=$_POST['entity']??'';
    $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
    $allowed=['categories','customers','suppliers'];
    if(!in_array($entity,$allowed,true)) throw new Exception('No está permitido eliminar este tipo de registro.');
    if($id===false||$id<1) throw new Exception('Identificador inválido.');
    try {
        $st=$pdo->prepare("DELETE FROM $entity WHERE id=?");
        $st->execute([$id]);
        if($st->rowCount()===0) throw new Exception('El registro no existe.');
    } catch(PDOException $ex) {
        if($ex->getCode()==='23000') throw new Exception('No se puede eliminar porque este registro está relacionado con otros datos del sistema.');
        throw $ex;
    }
    audit($pdo,'DELETE',$entity,$id,'Registro eliminado');
    flash('Registro eliminado correctamente.'); go('?p='.$entity);
 }
 if($a==='deactivate'){require_role(['admin','supervisor']);$entity=$_POST['entity']??'';$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);if($id===false||$id<1)throw new Exception('Identificador inválido.');if($entity==='products'){$st=$pdo->prepare('UPDATE products SET active=0 WHERE id=? AND active=1');$st->execute([$id]);}elseif($entity==='users'){if($id===(int)$_SESSION['user_id'])throw new Exception('No puedes desactivar tu propio usuario.');$st=$pdo->prepare('UPDATE users SET active=0 WHERE id=? AND active=1');$st->execute([$id]);}else throw new Exception('Operación no permitida.');if($st->rowCount()===0)throw new Exception('El registro no existe o ya está desactivado.');audit($pdo,'DEACTIVATE',$entity,$id,'Desactivación lógica');flash('Registro desactivado.');go('?p='.$entity);}
 if($a==='activate'){require_role(['admin']);$entity=$_POST['entity']??'';$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);if($id===false||$id<1)throw new Exception('Identificador inválido.');if($entity==='products'){$st=$pdo->prepare('UPDATE products SET active=1 WHERE id=? AND active=0');$st->execute([$id]);}elseif($entity==='users'){$st=$pdo->prepare('UPDATE users SET active=1 WHERE id=? AND active=0');$st->execute([$id]);}else throw new Exception('No está permitida la reactivación de este registro.');if($st->rowCount()===0)throw new Exception('El registro no existe o ya está activo.');audit($pdo,'ACTIVATE',$entity,$id,'Reactivación lógica');flash('Registro reactivado correctamente.');go('?p='.$entity);}
 if($a==='return'){
    require_role(['admin','supervisor']);$saleRaw=trim((string)($_POST['sale_id']??''));$pidRaw=trim((string)($_POST['product_id']??''));$qRaw=trim((string)($_POST['quantity']??''));
    if(!ctype_digit($saleRaw)||(int)$saleRaw<1||!ctype_digit($pidRaw)||(int)$pidRaw<1)throw new Exception('Número de venta o producto inválido.');
    if(!preg_match('/^[1-9]\d*$/',$qRaw))throw new Exception('La cantidad a devolver debe ser un entero mayor que cero.');
    $sale=(int)$saleRaw;$pid=(int)$pidRaw;$q=(int)$qRaw;$pdo->beginTransaction();
    $st=$pdo->prepare("SELECT si.*,s.status FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE si.sale_id=? AND si.product_id=? AND s.status='completada' FOR UPDATE");$st->execute([$sale,$pid]);$it=$st->fetch();if(!$it)throw new Exception('No existe ese detalle de venta.');
    $rs=$pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM sale_returns WHERE sale_id=? AND product_id=?');$rs->execute([$sale,$pid]);$returned=(int)$rs->fetchColumn();if($q>((int)$it['quantity']-$returned))throw new Exception('La cantidad supera las unidades aún disponibles para devolución.');
    $st=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');$st->execute([$pid]);$pr=$st->fetch();if(!$pr)throw new Exception('Producto no encontrado.');
    $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$q,$pid]);$pdo->prepare('INSERT INTO sale_returns(sale_id,product_id,quantity,user_id) VALUES(?,?,?,?)')->execute([$sale,$pid,$q,$_SESSION['user_id']]);
    $pdo->prepare("INSERT INTO stock_movements(product_id,user_id,type,quantity,before_stock,after_stock,reference,notes) VALUES(?,?, 'devolucion',?,?,?, ?, 'Devolución de venta')")->execute([$pid,$_SESSION['user_id'],$q,$pr['stock'],$pr['stock']+$q,'Venta #'.$sale]);$pdo->commit();audit($pdo,'RETURN','sales',$sale,'Devolución producto '.$pid.' cantidad '.$q);flash('Devolución registrada. Stock restituido.');go('?p=returns');
}
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$flash=$_SESSION['flash']??null;unset($_SESSION['flash']);

function render_sales(array $rows): void {
    ?>
    <div class="table-wrap"><table>
        <tr><th>N.º</th><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th>Total</th><th>Pago</th><th>Estado</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= h($r['id']) ?></td><td><?= h($r['created_at']) ?></td>
            <td><?= h($r['customer'] ?? 'Consumidor final') ?></td><td><?= h($r['full_name'] ?? '') ?></td>
            <td><?= money($r['total']) ?></td><td><?= h($r['payment_method'] ?? '') ?></td><td><?= h($r['status'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php
}
