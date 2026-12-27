<?php

namespace Dorguzen\Models;

use Dorguzen\Config\Config;
use Dorguzen\Core\DGZ_Model;

/**
 * Class BookClaim
 *
 * Dorguzen model template. Remember to create a DB table for this model.
 * The table name should be this exact model name, beginning in lowercase.
 * For example if this model's name is Users, the DB table name should be 'users'.
 * If the DB table name is different, add a $table property to this model and 
 * assign it a string with the table name. 
 */
class BookClaim extends DGZ_Model
{
    /**
     * ############### Properties and Methods ###############
     * All model classes must extend the parent model DGZ_Model 
     * to get the full ORM power of Dorguzen.
     * 
     */

    protected $table = 'book_claims';
    
    protected $id    = 'book_claim_id';

    protected $_columns = [];


    /**
     * Model data store. This will be used to hydrate the model 
     * on demand using a record id. This makes DGZ models double as 
     * repositories.
     */
    protected $data = [];

    /**
     * Parent relations
     * Example: ['Users' => 'user_id']
     * 
     * Where 'user_id' is the foreign key field representing the parent model (Users) used on this model.
     * If 'user_id' is not provided, Dorguzen will assume the foreign key on this table is 
     * 'users_id' (the parent class's name beginning in lowercase with a '_id' suffix)
     */
    protected $_hasParent = [];

    /**
     * Child relations
     * Example: ['Orders' => 'order_user_id']
     * 
     * Where 'order_user_id' is the foreign key field representing this model used on the child model.
     * If 'order_user_id' is not provided, Dorguzen will assume the foreign key on the child
     * table is the name of this class (parent) beginning in lowercase with a '_id' suffix)
     */
    protected $_hasChild = [];



    /* Optional fields
     * ----------------
     * protected string $id      (if the table's primary key field is something other than 'id' or 
     *                              the model name followed by a '_id' suffix).
     * 
     * protected string $table     (if the table's name not the model name beginning in lowercase
    */

    public function __construct(Config $config)
    {
        parent::__construct($config);
    }
}