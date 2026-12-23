<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/error_reporting.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_transaction.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_entry.php";
//require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";

$dbm = new DB_manager($_SERVER["DOCUMENT_ROOT"]."/dbit/config/db_ds.txt");
$db = $dbm->connect();

function tst_create($db, &$itm){
    $itm = new Transaction($db, tags: [
        'prj/semester', 'prs/anders'
    ]);
    $itm->dump();   
}

function tst_view(&$itm){
    echo "<h2>View entry</h2>";
    echo "<br><pre>"; print_r($itm->get()); echo "</pre>";
}

function tst_change($db, &$itm){
    
    $ent = new Entry($db, note: "Ett entry");
    $itm->add_entry($ent);

    $itm->parse([
        'subject' => "En test transaktion",
        'date' => '2026-10-10',
        'target' => 1234,
        'note' => 'En notering i transaktionen',
    ]);
    $itm->dump();    
}

function tst_add(&$itm){
    $itm->save();
}

function tst_load($db, &$itm, $id){
    $itm = new Transaction($db, id: $id);
    $itm->load();
    $itm->dump();
}

function tst_update($db, &$itm){
    $itm->add_tag("prs/annie");
    $itm->rem_tag("prs/anders");
    $itm->target = 79;
    $itm->note = "Ändrad note";

    $ent = new Entry(
        $db, 
        node_id: 5,
        total: 100,
        direction: 'from',
        note: "Ett andry entry"
    );
    $itm->add_entry($ent);

    $itm->dump();
    $itm->save();
}

function tst_delete($db, $id){
    $itm = new Transaction($db, id: $id);
    $itm->load();
    $itm->delete();
}

/*
tst_create($db, $itm);
tst_change($db, $itm);
tst_add($itm);
*/

//tst_view($itm);

/*
tst_load($db, $itm, 533);
tst_update($db, $itm);
*/

tst_delete($db, 533);





