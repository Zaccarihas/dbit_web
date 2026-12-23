<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_abs_tbl.php";

abstract class DBit_Index_Table extends DBit_Table {

    public $id;

    public function __construct(
        $db,
        $sql_get,
        $sql_add,
        $sql_upd,
        $sql_del,
        $id = null
    ){

        parent::__construct(
            $db,
            $sql_get,
            $sql_add,
            $sql_upd,
            $sql_del
        );
        $this->id = $id;
    }

    public function is_new(){
        return $this->id === null;
    }

    public function exists(){
        $qry = $this->db->prepare($this->sql_get);
        $qry->bindValue(':id', $this->id);
        DB_manager::run($qry);
        return !empty($qry->fetchAll(PDO::FETCH_ASSOC));
    }

    abstract function get();

    public function load(){
        if(!$this->is_new()){
            $qry = $this->db->prepare($this->sql_get);
            $qry->bindValue(':id', $this->id);
            DB_manager::run($qry);

            if($this->exists()){
                $this->parse($qry->fetchAll(PDO::FETCH_ASSOC)[0]);    
            } else {
                $this->id = null;
            }
        }
    }

    public function save($attributes = null, $new = false){

        $sql = ($new || $this->is_new())?$this->sql_add:$this->sql_upd;
        print_r($attributes);
        print_r($this->get());
        $qry = $this->db->prepare($sql);
        DB_manager::run($qry, $attributes??$this->get());

        // Get node id if new node has been added
        $this->id = $this->is_new()?$this->db->lastInsertId():$this->id;
    }

    public function delete(){
        if(!$this->is_new()){
            $qry = $this->db->prepare($this->sql_del);
            $qry->bindValue(':id', $this->id);
            DB_manager::run($qry);
        }
    }

}