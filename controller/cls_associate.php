<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_associate.php";

class Associate {

    protected $dbg = false;

    private $db;
    public $id;
    private $type;
    public $title;
    public $parent;
    public $description;
    public $note;
    public $location;

    // Define the needed tables
    private $tbl_node;
    private $tbl_associate;

    public function __construct(
        $db,
        $id = null,
        $title = null,
        $parent = null,
        $description = null,
        $note = null,
        $location = null
    ){

        $this->db = $db;
        $this->id = $id;
        $this->title = $title;
        $this->parent = $parent;
        $this->description = $description;
        $this->note = $note;
        $this->location = $location;
        $this->type = "Associate";
        
        $this->tbl_node = New Node(
            $this->db, 
            id: $this->id, 
            title: $this->title,
            parent: $this->parent,
            description: $this->description,
            note: $this->note
        );

        $this->tbl_associate = New AssociateInfo(
            $this->db,
            id: $this->id,
            location: $this->location
        );

    }


    public function get(){
        return [
            'id' => $this->id,
            'title' => $this->title,
            'parent' => $this->parent,
            'type' => $this->type,
            'description' => $this->description,
            'note' => $this->note,
            'location' => $this->location
        ];
    }

    public function save($attributes = null){

        // Save the node-information        
        $attributes = $this->get();
        unset($attributes["location"]);
        $attributes["label"] = null;
        $attributes["subgroup"] = null;
        $this->tbl_node->parse($attributes);
        $this->tbl_node->save();

        // Save the Associate information
        if($this->location !== null) {

            // Put attributes from associate-object to the associate-table-object
            $attributes = [
                'id' => $this->id,
                'location' => $this->location
            ];
            $this->tbl_associate->parse($attributes);

            // If associate info alread exists - update the existing post
            $this->tbl_associate->save(new: !$this->tbl_associate->exists());
        }     

    }

    public function parse($src){
        foreach($src as $key => $value){
            $this->$key = $value;
        }
    }

    public function is_new(){
        return $this->id == null;
    }

    public function load(){
        // Update with stored node-data
        $this->tbl_node->id = $this->id;
        $this->tbl_node->load();
        $attributes = $this->tbl_node->get();
        unset($attributes["label"]);
        unset($attributes["subgroup"]);
        $this->parse($attributes);

        $this->tbl_associate->id = $this->id;
        $this->tbl_associate->load();
        $this->location = $this->tbl_associate->location;

    }

    public function delete(){

        if(!$this->tbl_node->is_new()){
            // Delete the node
            $this->tbl_node->delete();

            // Delete the Associate
            $this->tbl_associate->delete();
        }

    }

    public function dump(){
        echo "<br>Associate dump";
        print_r($this->get());
    }
}