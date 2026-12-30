<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_abs_idx_tbl.php";
class AccountInfo extends DBit_Index_Table {

    public $upper_limit;
    public $lower_limit;
    public $trustee;
    public $alias_id;
    public $rate;

    protected $init_sql_get = <<< SQL
    SELECT * FROM accounts WHERE id = :id
    SQL;

    protected $init_sql_add = <<< SQL
    INSERT INTO accounts(id, upper_limit, lower_limit, trustee, alias_id, rate)
    VALUES (:id, :upper_limit, :lower_limit, :trustee, :alias_id, :rate)
    SQL;

    protected $init_sql_upd = <<< SQL
    UPDATE accounts
    SET upper_limit = :upper_limit, lower_limit = :lower_limit, trustee = :trustee, alias_id = :alias_id, rate = :rate
    WHERE id = :id
    SQL;

    protected $init_sql_del = <<< SQL
    DELETE FROM accounts
    WHERE id = :id
    SQL;

    public function __construct(
        $db,
        $id = null,
        $upper_limit = null,
        $lower_limit = 0,
        $trustee = null,
        $alias_id = null,
        $rate = null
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

        $this->upper_limit = $upper_limit;
        $this->lower_limit = $lower_limit;
        $this->trustee = $trustee;
        $this->alias_id = $alias_id;
        $this->rate = $rate;
    }

    public function get(){
        return [
            'id' => $this->id,
            'upper_limit' => $this->upper_limit,
            'lower_limit' => $this->lower_limit,
            'trustee' => $this->trustee,
            'alias_id' => $this->alias_id,
            'rate' => $this->rate,
        ];
    }

    public function dump() {
        echo "<br>Accounts dump<hr>";
        parent::dump();
    }
}