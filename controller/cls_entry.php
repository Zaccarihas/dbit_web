<?php
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_db_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_datatransfer_manager.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_abs_idx_tbl.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tbl_node.php";
require_once $_SERVER["DOCUMENT_ROOT"]."/dbit/controller/cls_tags.php";

class Entry extends DBit_Index_Table{

    // Specific fields of the table
    public $transaction;
    public $node = null;
    public $total;
    public $direction;
    public $status;
    public $method;
    public $reference;
    public $receipt;
    public $product;
    public $quantity;
    public $unit;
    public $note;
    public $tags;
    private $dtam;


    // Necessary queries
    protected $init_sql_get = <<< SQL
    SELECT * FROM vw_entries WHERE id = :id
    SQL;

    protected $init_sql_add = <<< SQL
    INSERT INTO entries(entry_id, transaction_id, node, total, ent_domain, ent_direction)
    VALUES (:id, :transaction, :node, :total, :domain, :direction)
    SQL;

    protected $sql_add_spec_account = <<< SQL
    INSERT INTO ents_account(entry_id, transfer_method, status)
    VALUES (:id, :method, :status)
    SQL;

    protected $sql_add_spec_associate = <<< SQL
    INSERT INTO ents_associate(entry_id, reference, receipt)
    VALUES (:id, :reference, :receipt)
    SQL;

    protected $sql_add_spec_category = <<< SQL
    INSERT INTO ents_category(entry_id, quantity, unit, product, entry_note)
    VALUES (:id, :quantity, :unit, :product, :note)
    SQL;

    protected $init_sql_upd = <<< SQL
    UPDATE entries
    SET transaction_id = :transaction, node = :node, total = :total, ent_domain = :domain, ent_direction = :direction
    WHERE entry_id = :id
    SQL;

    protected $sql_upd_spec_account = <<< SQL
    UPDATE ents_account
    SET transfer_method = :method, node = :node, total = :total, ent_domain = :domain, ent_direction = :direction
    WHERE entry_id = :id
    SQL;

    protected $sql_upd_spec_associate = <<< SQL
    UPDATE ents_associate
    SET reference = :reference, receipt = :receipt
    WHERE entry_id = :id
    SQL;

    protected $sql_upd_spec_category = <<< SQL
    UPDATE ents_category
    SET quantity = :quantity, unit = :unit, product = :product, entry_note = :note
    WHERE entry_id = :id
    SQL;

    protected $init_sql_del= <<< SQL
    DELETE FROM entries
    WHERE entry_id = :id
    SQL;

    protected $sql_del_accounts = <<< SQL
    DELETE FROM ents_account
    WHERE entry_id = :id
    SQL;

    protected $sql_del_associates = <<< SQL
    DELETE FROM ents_associate
    WHERE entry_id = :id
    SQL;

    protected $sql_del_categories = <<< SQL
    DELETE FROM ents_category
    WHERE entry_id = :id
    SQL;

    public function __construct(
        $db,
        $id = null, 
        $transaction = null,
        $node_id = null,
        $total = null,
        $direction = null,
        $status = null,
        $method = null,
        $reference = null,
        $receipt = null,
        $product= null,
        $quantity = null, 
        $unit = null,  
        $note = null,
        $tags = []
    ){

        parent::__construct(
            $db,
            $this->init_sql_get,
            $this->init_sql_add,
            $this->init_sql_upd,
            $this->init_sql_del,
            $id
        );

        $this->transaction = $transaction;
        $this->total = $total;
        $this->direction = $direction;
        $this->status = $status;
        $this->method = $method;
        $this->reference = $reference;
        $this->receipt = $receipt;
        $this->product= $product;
        $this->quantity = $quantity; 
        $this->unit = $unit;  
        $this->note = $note;
        $this->tags = new Tags($this->db, item: $node_id, category: 'ent', tags: $tags);

        // Set value for node info
        if ($node_id !== null) {
            $this->node = new Node($this->db, id: $node_id);
            $this->node->load();
        }

        // Create a datatransferl manager
        $this->dtam = new Datatransfer_manager();
    }

    public function domain(){
        return in_array($this->node->type, ['Account', 'Associate'],true)?'balance':'result';
    }

    public function dump(){
        echo "<br>Entry dump";
        parent::dump();
    }

    // Store the entry temporarly in the Session variable
    public function store(){
        $_SESSION["entry"] = $this->get();
        $_SESSION["entry"]["prompt"] = $this->node->prompt();
    }

    // Retrive the entry from the Session variable
    public function retrive(){
        $this->parse($this->dtam->session["entry"]);
    }

    // Remove the entry from the Session variable
    public function remove(){
        unset($_SESSION["entry"]);
    }

    public function get(){
        return [
            'id' => $this->id,
            'transaction' => $this->transaction,
            'node' => $this->node->id,
            'label' => $this->node->label,
            'title' => $this->node->title,
            'type' => $this->node->type,
            'total' => $this->total,
            'direction' => $this->direction,
            'status' => $this->status,
            'method' => $this->method,
            'reference' => $this->reference,
            'product' => $this->product,
            'unit' => $this->unit,
            'note' => $this->note,
            'tags' => $this->tags
        ];
    }

    public function load(){
        parent::load();
        if ($this->node !== null) {
            $this->node = new Node($this->db, id: $this->node);
            $this->node->load();
        }
        $this->tags->item = $this->id;
        $this->tags->load();
    }

    public function save($attributes = null){

        try {
            // Clear the database from previous spec info
            $this->delete_spec_info();
            
            // Save to main entries table
            if($this->node === null) { throw new Exception("Node must be set to save entry"); }
            parent::save([
                ':id' => $this->id,
                ':transaction' => $this->transaction,
                ':node' => $this->node->id,
                ':total' => $this->total,
                ':domain' => $this->domain(),
                ':direction' => $this->direction
            ]);

            // Save specific entry information
            if($this->node->type !== 'Depot') {
                $attributes = [':id' => $this->id];

                switch ($this->node->type) {
                    case 'Account':

                        $sql = $this->sql_add_spec_account;
                        $attributes = [...$attributes, ...[
                            ':method' => $this->method,
                            ':status' => $this->status
                        ]];
                        break;
                    case 'Associate':

                        $sql = $this->sql_add_spec_associate;
                        $attributes = [...$attributes, ...[
                            ':reference' => $this->reference,
                            ':receipt' => $this->receipt
                        ]];
                        break;
                    case 'Category': 
                        $sql = $this->sql_add_spec_category;
                        $attributes = [...$attributes, ...[
                            ':quantity' => $this->quantity,
                            ':unit' => $this->unit,
                            ':product' => $this->product,
                            ':note' => $this->note
                        ]];
                        break;
                    default:
                        $sql = '';
                }

            
                $qry = $this->db->prepare($sql);
                DB_manager::run($qry, $attributes);  

            }

            // Save tags
            $this->tags->item = $this->id;
            $this->tags->save();
        } catch (Exception $e) {
            throw $e;
        }
        
    }

    private function delete_spec_info(){
        $sqls = [$this->sql_del_accounts, $this->sql_del_associates, $this->sql_del_categories];
        foreach($sqls as $sql){
            $qry = $this->db->prepare($sql);
            $qry->bindValue(':id', $this->id);
            DB_manager::run($qry);
        }
    }

    public function delete(){
        if(!$this->is_new()){
            // Remove all tags
            $this->tags->clear();
            echo "<br>Entry tags deleted";

            // Remove type specific info
            $this->delete_spec_info();
            echo "<br>Specific entry info deleted";

            parent::delete();
            echo "<br>Entry deleted!";
        }
    }

    public function add_tag($tag){
        $this->tags->add([$tag]);
    }

    public function rem_tag($tag){
        $this->tags->remove([$tag]);
    }


}