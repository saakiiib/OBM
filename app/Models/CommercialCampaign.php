<?php
namespace App\Models;
class CommercialCampaign extends \Illuminate\Database\Eloquent\Model {protected $guarded=['id'];protected $casts=['enabled'=>'boolean','starts_at'=>'datetime','ends_at'=>'datetime'];}
