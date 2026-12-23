<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_abs_tbl.php";

class Tags {

    public $db;
    public $item;
    public $tags;
    public $category;

    protected $sql_get = <<< SQL
    SELECT tag FROM tags WHERE item = :item AND category=:category
    SQL;

    protected $sql_add = <<< SQL
    INSERT INTO tags(item, tag, category)
    VALUES (:item, :tag, :category)
    SQL;

    protected $sql_clear = <<< SQL
        DELETE FROM tags
        WHERE item = :item AND category = :category
    SQL;

    public function __construct(
        $db,
        $item,
        $category,
        $tags = [],
    )
    {
        $this->db = $db;
        $this->item = $item;
        $this->category = $category;
        $this->tags = $tags;
    }

    public function is_new(){
        return $this->item === null;
    }

    public function add($tags){
        if(isset($this->tags)) {
            if(empty($this->tags)) {
                $this->tags = $tags;
            } 
            else {
                $new_tags = array_diff($tags, $this->tags);
                $this->tags = [...$this->tags, ...$new_tags];
            }
        }
    }

    public function remove($tags){
        if(isset($this->tags)) {
            $this->tags = array_diff($this->tags, $tags);
        }
    }

    public function get(){
        return [
            'item' => $this->item,
            'tags' => $this->tags,
            'category' => $this->category
        ];
    }

    public function load(){
        if(!$this->is_new()){
            $qry = $this->db->prepare($this->sql_get);
            $qry->bindValue(':item', $this->item);
            $qry->bindValue(':category', $this->category);
            DB_manager::run($qry);

            $this->tags = $qry->fetchAll(PDO::FETCH_COLUMN);
        }
    }

    public function save(){

        // Remove all previous tags from database
        $this->clear();

        // Add tags to database
        $qry = $this->db->prepare($this->sql_add);
        foreach($this->tags as $tag) {
            DB_manager::run($qry, [
                ':item' => $this->item,
                ':category' => $this->category,
                ':tag' => $tag
            ]);
        }
    }

    public function clear(){
        $qry = $this->db->prepare($this->sql_clear);
        $qry->bindValue(':item', $this->item);
        $qry->bindValue(':category', $this->category);
        DB_manager::run($qry);
    }

    public function dump() {
        echo "<br>Tag dump<hr>";
        echo "<br>Item: "; var_dump($this->item);
        echo "<br>Category: "; var_dump($this->category);
        echo "<br>Tags:<br><pre>"; print_r($this->tags);
        echo "</pre><hr>";
    }




}