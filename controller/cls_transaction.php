<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_datatransfer_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_abs_idx_tbl.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_entry.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tags.php";

class Transaction extends DBit_Index_Table{

    // Specific fields of the table
    public $subject;
    public $date;
    public $target;
    public $note;
    public $entries;
    public $tags;
    private $dtam;

    // Necessary queries
    protected $init_sql_get = <<< SQL
    SELECT * FROM vw_transactions WHERE id = :id
    SQL;

    protected $init_sql_add = <<< SQL
    INSERT INTO transactions(transaction_id, subject, transaction_date, target_total, trn_note)
    VALUES (:id, :subject, :date, :target, :note)
    SQL;

    protected $init_sql_upd = <<< SQL
    UPDATE transactions
    SET subject = :subject, transaction_date = :date, target_total = :target, trn_note = :note
    WHERE transaction_id = :id
    SQL;

    protected $init_sql_del= <<< SQL
    DELETE FROM transactions
    WHERE transaction_id = :id
    SQL;

    private $sql_load_entries = <<< SQL
    SELECT entry_id 
    FROM entries 
    WHERE transaction_id = :id 
    ORDER BY entry_id
    SQL;

    public function __construct(
        $db,
        $id = null,
        $subject = null,
        $date = null,
        $target = null,
        $note = null,
        $entries = [],
        $tags = [],

    ){
        parent::__construct(
            $db,
            $this->init_sql_get,
            $this->init_sql_add,
            $this->init_sql_upd,
            $this->init_sql_del,
            $id
        );

        $this->subject = $subject;
        $this->date = $date;
        $this->target = $target;
        $this->note = $note;
        $this->entries = $entries;
        $this->tags = new Tags($this->db, item: $id, category: 'trn', tags: $tags);
    }

    public function dump(){
        echo "<br>Transaction dump";
        parent::dump();
    }

        // Store the entry temporarly in the Session variable
    public function store(){
        $_SESSION["transaction"] = $this->get();
    }

    // Retrive the entry from the Session variable
    public function retrive(){
        $this->parse($this->dtam->session["transaction"]);
    }

    // Remove the entry from the Session variable
    public function remove(){
        unset($_SESSION["transaction"]);
    }

    public function get(){
        
        $transaction = [
            'id' => $this->id,
            'subject' => $this->subject,
            'date' => $this->date,
            'target' => $this->target,
            'note' => $this->note,
            'tags' => $this->tags->get()
        ];

        $entries = [];
        foreach($this->entries as $entry) {
            $entries[] = $entry->get();
        }
        $transaction["entries"] = $entries;

        return $transaction;
    
    }

    public function load(){
        parent::load();

        // Load all tags
        $this->tags->load();

        // Load all entries.
        $this->entries = [];
        $qry = $this->db->prepare($this->sql_load_entries);
        $qry->bindValue(':id', $this->id);
        DB_manager::run($qry);
        $entries = $qry->fetchAll(PDO::FETCH_COLUMN);
        foreach($entries as $entry){
            $this->entries[] = $entry->get();
        }
    }

    public function save($attributes = null){
        
        // Save to main transaction table
        parent::save([
            ':id' => $this->id,
            ':subject' => $this->subject,
            ':date' => $this->date,
            ':target' => $this->target,
            ':note' => $this->note,
        ]);

        // Save related entries
        foreach($this->entries as $entry){
            $entry->transaction = $this->id;
            try {
                $entry->save();
            } catch (Throwable) {
            }
        }

        // Save tags
        $this->tags->item = $this->id;
        $this->tags->save();

    }

    public function delete(){
        if(!$this->is_new()){
            // Remove all tags
            $this->tags->clear();

            // Remove all entries
            foreach($this->entries as $entry){
                echo "<br>Delete entry ".$entry->id;
                $entry->delete();
            }
        
            // Remove the transaction
            parent::delete();
        }
    }

    public function entry_idx($id){
        foreach($this->entries as $idx => $entry){
            if($entry->id === $id) { 
                return $idx;
            }
        }
    }

    public function add_entry($entry) {
        $entry->transaction = $this->id;
        $this->entries[] = $entry;
    }

    public function remove_entry($idx) {
        unset($this->entries[$idx]);        
    }

    public function add_tag($tag){
        $this->tags->add([$tag]);
    }

    public function rem_tag($tag){
        $this->tags->remove([$tag]);
    }


}
