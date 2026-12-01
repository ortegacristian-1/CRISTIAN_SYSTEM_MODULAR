<?php
if(in_array($page,['customers','suppliers','categories'])){
require_role(['admin','supervisor']);
$cols=['customers'=>['name'=>'Nombre','document'=>'Documento/NIT','phone'=>'Teléfono','email'=>'Correo','address'=>'Dirección'],'suppliers'=>['name'=>'Nombre','contact'=>'Contacto','phone'=>'Teléfono','email'=>'Correo','address'=>'Dirección'],'categories'=>['name'=>'Nombre','description'=>'Descripción']][$page];
$editId=filter_var($_GET['edit']??0,FILTER_VALIDATE_INT); if($editId===false||$editId<0)$editId=0;
$editing=[]; if($editId){$st=$pdo->prepare("SELECT * FROM $page WHERE id=?");$st->execute([$editId]);$editing=$st->fetch()?:[];if(!$editing)throw new Exception('El registro solicitado para editar no existe.');}
$rows=table($pdo,"SELECT * FROM $page ORDER BY id DESC");
$titulos = [
    'customers' => 'Gestión de clientes',
    'suppliers' => 'Gestión de proveedores',
    'categories' => 'Gestión de categorías'
];
?>

<h1><?= h($titulos[$page] ?? 'Gestión de registros') ?></h1>
<section class="panel"><h3><?=$editId?'Editar registro':'Registrar nuevo registro'?></h3><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="simple_save"><input type="hidden" name="entity" value="<?=$page?>"><input type="hidden" name="id" value="<?=$editId?>"><div class="grid">
<?php foreach($cols as $n=>$l): $v=$editing[$n]??''; ?><div><label for="<?=h($n)?>"><?=h($l)?></label><?php if($n==='email'): ?><input id="<?=h($n)?>" name="<?=h($n)?>" type="email" maxlength="254" <?=($page==='customers'?'required':'')?> value="<?=h($v)?>" placeholder="correo@ejemplo.com"><?php elseif(in_array($n,['document','phone'],true)): ?><input id="<?=h($n)?>" name="<?=h($n)?>" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="<?=($n==='document'?20:15)?>" value="<?=h($v)?>" oninput="this.value=this.value.replace(/[^0-9]/g,'')"><?php elseif($n==='description'||$n==='address'): ?><textarea id="<?=h($n)?>" name="<?=h($n)?>" maxlength="<?=($n==='description'?500:255)?>"><?=h($v)?></textarea><?php else: ?><input id="<?=h($n)?>" name="<?=h($n)?>" type="text" maxlength="150" <?=in_array($n,['name','contact'],true)?'class="name-only" pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñÀ-ÿ .\'-]+"':''?> required value="<?=h($v)?>"><?php endif; ?></div><?php endforeach; ?>
</div><button class="btn btn-primary"><?=$editId?'Guardar cambios':'Registrar'?></button><?php if($editId):?> <a class="btn btn-light" href="?p=<?=$page?>">Cancelar</a><?php endif?></form></section>
<section class="panel"><p class="muted">Puedes editar cualquier registro. La eliminación definitiva está disponible solo para administradores y se bloqueará automáticamente si existen ventas, compras o productos relacionados.</p><div class="table-wrap"><table><tr><th>ID</th><?php foreach($cols as $l)echo '<th>'.h($l).'</th>';?><th>Acciones</th></tr><?php foreach($rows as $r):?><tr><td><?=$r['id']?></td><?php foreach($cols as $n=>$l)echo '<td>'.h($r[$n]??'').'</td>';?><td class="actions"><a class="btn btn-light" href="?p=<?=$page?>&edit=<?=$r['id']?>">Editar</a><?php if($role==='admin'):?><form method="post" class="inline" onsubmit="return confirm('¿Eliminar definitivamente este registro? Esta acción no se puede deshacer.');"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="delete_record"><input type="hidden" name="entity" value="<?=$page?>"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-light" type="submit">Eliminar</button></form><?php endif?></td></tr><?php endforeach?></table></div></section><?php }

