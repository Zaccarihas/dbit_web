<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/error_reporting.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_entry.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";

$dbm = new DB_manager($_SERVER["DOCUMENT_ROOT"]."/dbit/config/db_ds.txt");
$db = $dbm->connect();

function tst_create($db, &$itm){
    $itm = new Entry($db, tags: [
        'prj/semester', 'prs/anders'
    ]);
    $itm->dump();   
}

function tst_view(&$itm){
    echo "<h2>View entry</h2>";
    echo "<br><pre>"; print_r($itm->get()); echo "</pre>";
}

function tst_change($db, &$itm){
    
    $node = new Node($db, id: 106);
    $node->load();

    $itm->parse([
        'transaction' => 1,
        'node' => $node,
        'total' => 4321,
        'direction' => 'to',
        'method' => 'card_7115',
        'reference' => 'Kassör 12',
        'product' => 3,
        'unit' => 'pcs',
        'note' => 'En notering'
    ]);
    $itm->dump();    
}

function tst_add(&$itm){
    $itm->save();
}

function tst_load($db, &$itm){
    $itm = new Entry($db, id: 2103);
    $itm->load();
    $itm->dump();
}

function tst_update($db, &$itm){
    $itm->add_tag("prs/proxy");
    $itm->rem_tag("prs/annie");
    $itm->total = 79;
    $itm->status = "test";

    $new_node = new Node($db, id: 54);
    $new_node->load();
    $itm->node = $new_node;

    $itm->dump();
    $itm->save();
}

function tst_delete(&$itm){
    $itm->delete();
}

//tst_create($db, $itm);
//tst_change($db, $itm);
//tst_view($itm);
//tst_add($itm);
tst_load($db, $itm);
//tst_update($db, $itm);
tst_delete($itm);





