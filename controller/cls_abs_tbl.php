<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
abstract class DBit_Table {

    protected $db;
    protected $dbg = false;

    protected $sql_get;
    protected $sql_add;
    protected $sql_upd;
    protected $sql_del;

    public function __construct(
        $db,
        $sql_get,
        $sql_add,
        $sql_upd,
        $sql_del,
    ){
        $this->db = $db;
        $this->sql_get = $sql_get;
        $this->sql_add = $sql_add;
        $this->sql_upd = $sql_upd;
        $this->sql_del = $sql_del; 
    }

    public function parse($src){
        foreach($src as $key => $value){
            $this->$key = $value;
        }
    }

    public function dump() {
        foreach($this->get() as $attribute => $value){
            echo "<br>".$attribute.": "; 
            if(is_array($value) or is_object($value)){
                echo "<br><pre>"; print_r($value); echo "</pre>";
            }
            else {
                var_dump($value);
            }
        }
        echo "<hr>";
    }

    abstract function get();

    abstract function load();

    abstract function save($attributes = null);
        
    abstract function delete();

}