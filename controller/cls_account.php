<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_account.php";

class Account {

    private $db;
    public $id;
    public $label;
    public $title;
    public $parent;
    private $type;
    private $subgroup;
    public $description;
    public $note;
    public $upper_limit;
    public $lower_limit;
    public $trustee;
    public $alias_id;
    public $rate;
    public $reconciled;
    public $rec_total;
    public $cur_total;

    private $tbl_node;
    private $tbl_account;
    private $tbl_recons;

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
        $alias_id = null, 
        $rate = null,
        $note = null
        ){

        $this->db = $db;
        $this->id = $id;
        $this->label = $label;
        $this->title = $title;
        $this->parent = $parent;
        $this->description = $description;
        $this->upper_limit = $upper_limit;
        $this->lower_limit = $lower_limit;
        $this->trustee = $trustee;
        $this->alias_id = $alias_id;
        $this->rate = $rate;
        $this->note = $note;

        $this->tbl_node = New Node(
            $this->db, 
            id: $this->id, 
            label: $this->label,
            title: $this->title,
            parent: $this->parent,
            type: "Account",
            description: $this->description,
            note: $this->note
        );

        $this->tbl_account = New AccountInfo(
            $this->db, 
            id: $this->id, 
            upper_limit: $this->upper_limit,
            lower_limit: $this->lower_limit,
            trustee: $this->trustee,
            alias_id: $this->alias_id,
            rate: $this->rate
        );

    }

    public function is_new(){
        return $this->id === null;
    }

    public function parse($src){
        foreach($src as $key => $value){
            $this->$key = $value;
        }
    }

    private function account_pst_required(){
        return 
            $this->upper_limit !== null || 
            $this->lower_limit !== null || 
            $this->trustee !== null || 
            $this->alias_id !== null || 
            $this->rate !== null;
    }

    public function get(){
        $node_attributes = $this->tbl_node->get();
        $account_attributes = $this->tbl_account->get();
        unset($account_attributes['id']);
        return array_merge($node_attributes, $account_attributes);
    }

    private function get_node_attribs(){
        return [
            'id' => $this->id,
            'label' => $this->label,
            'title' => $this->title,
            'parent' => $this->parent,
            'type' => 'Account',
            'subgroup' => null,
            'description' => $this->description,
            'note' => $this->note
        ];
    }

    private function get_account_attribs(){
        return [
            'id' => $this->id,
            'upper_limit' => $this->upper_limit,
            'lower_limit' => $this->lower_limit,
            'trustee' => $this->trustee,
            'alias_id' => $this->alias_id,
            'rate' => $this->rate
        ];
    }

    private function push(){
        $this->tbl_node->parse($this->get_node_attribs());
        $this->tbl_account->parse($this->get_account_attribs());
    }

    public function pull(){
        $node_attribs = $this->tbl_node->get();
        $account_attribs = $this->tbl_account->get();
        unset($account_attribs['id']);
        $this->parse(array_merge($node_attribs,$account_attribs));
    }

    public function load(){
        if(!$this->is_new()){
            // Load attributes to the separate tables
            $this->tbl_node->load();
            $this->tbl_account->load();

            // Syncronize table attributes to account instance
            $this->pull();
        }
    }

    public function save($attributes = null, $new=false){

        $this->push();
        $this->tbl_node->save();

        // Synchronize the id
        $this->tbl_account->id = $this->tbl_node->id;
        
        // Check if there is a need for a post in the account table
        if($this->account_pst_required()){
            $this->tbl_account->save(new: $this->id == null);
        }

        $this->id = $this->tbl_node->id;                
    }

    public function delete(){
        if(!$this->is_new()){

            $this->tbl_account->delete();
            $this->tbl_node->delete();

        }

    }

}
