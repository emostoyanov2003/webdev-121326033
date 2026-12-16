<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EnglishApiSession extends Model
{
    protected $table='english_api_sessions';
    protected $fillable=['user_id','token_hash','browser_session','expires_at'];
    protected $hidden=['token_hash','browser_session'];
    protected $casts=['expires_at'=>'datetime'];
    public function user(){return $this->belongsTo(EnglishUser::class,'user_id');}
}
