<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_abs_idx_tbl.php";
class AssociateInfo extends DBit_Index_Table {

    public $location;

    protected $init_sql_get = <<< SQL
    SELECT * FROM associates WHERE id = :id
    SQL;

    protected $init_sql_add = <<< SQL
    INSERT INTO associates(id, location)
    VALUES (:id, :location)
    SQL;

    protected $init_sql_upd = <<< SQL
    UPDATE associates
    SET location = :location
    WHERE id = :id
    SQL;

    protected $init_sql_del = <<< SQL
    DELETE FROM associates
    WHERE id = :id
    SQL;

    public function __construct(
        $db,
        $id = null,
        $location = null
    )
    {
        parent::__construct(
            $db,
            $this->init_sql_get,
            $this->init_sql_add,
            $this->init_sql_upd,
            $this->init_sql_del,
            $id
        );

        $this->location = $location;
    }

    public function get(){
        return [
            'id' => $this->id,
            'location' => $this->location
        ];
    }

    public function dump() {
        echo "<br>Associate dump<hr>";
        parent::dump();
    }
}