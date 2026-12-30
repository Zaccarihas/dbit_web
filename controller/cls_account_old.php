<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";

class Account extends Node{

    public $upper_limit;
    public $lower_limit;
    public $trustee;
    public $alias;
    public $rate;
    public $reconciled;
    public $rec_total;
    public $cur_total;


    protected $sql_get = <<< SQL
    SELECT * FROM vw_accounts
    WHERE id = :id
    SQL;
    
    private $sql_add_account = <<< SQL
    INSERT INTO accounts(account_id, upper_limit, lower_limit, trustee, alias_id, rate)
    VALUES (:id, :upper_limit, :lower_limit, :trustee, :alias, :rate)
    SQL;

    private $sql_upd_account = <<< SQL
    UPDATE accounts
    SET upper_limit = :upper_limit, lower_limit = :lower_limit, trustee = :trustee, alias_id = :alias, rate = :rate
    WHERE account_id = :id
    SQL;

    private $sql_del_account = <<< SQL
    DELETE FROM accounts
    WHERE account_id = :id
    SQL;


    public function __construct(
        $db,
        $id = null, 
        $label = null, 
        $title = null, 
        $parent = null,
        $description = null,
        $upper_limit = null,
        $lower_limit = null,
        $trustee = null,
        $alias = null, 
        $rate = null,
        $note = null
        ){

        parent::__construct(
            $db,
            id: $id,
            label: $label,
            title: $title,
            parent: $parent,
            description: $description,
            note: $note
        );

        $this->upper_limit = $upper_limit;
        $this->lower_limit = $lower_limit;
        $this->trustee = $trustee;
        $this->alias = $alias;
        $this->rate = $rate;
    }



    public function get(){
        $attributes = parent::get();
        $attributes["upper_limit"] = $this->upper_limit;
        $attributes["lower_limit"] = $this->lower_limit;
        $attributes["trustee"] = $this->trustee;
        $attributes["alias"] = $this->alias;
        $attributes["rate"] = $this->rate;
        $attributes["reconciled"] = $this->reconciled;
        $attributes["rec_total"] = $this->rec_total;
        $attributes["cur_total"] = $this->cur_total;
        return $attributes;
    }



    public function save($attributes = null, $new=false){

        // Node general query
        $is_new = $this->is_new();
        $attributes = [
            'id' => $this->id,
            'label' => $this->label,
            'title' => $this->title,
            'parent' => $this->parent,
            'type' => 'Account',
            'subgroup' => null,
            'description' => $this->description,
            'note' => $this->note
        ];
        parent::save($attributes);

        // Save the account specific information
        $sql = $is_new?$this->sql_add_account:$this->sql_upd_account;
        $qry = $this->db->prepare($sql);
        DB_manager::run($qry, [
            'id' => $this->id,
            'upper_limit' => $this->upper_limit,
            'lower_limit' => $this->lower_limit,
            'trustee' => $this->trustee,
            'alias' => $this->alias,
            'rate' => $this->rate
        ]);

    }



    public function delete(){
        if(!$this->is_new()){

            parent::delete();

            // Delete the account specific information from the Accounts-table
            $qry = $this->db->prepare($this->sql_del_account);
            $qry->bindValue(':id', $this->id);
            DB_manager::run($qry);

        }

    }

}
