<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class historyModel extends Model {
    protected $fillable = ['user_id','action','auditable_type','auditable_id','old_values','new_values','ip','user_agent'];

    // helper static method
    public static function log($userId, $action, $model, $modelId=null, $old=null, $new=null){
        return self::create([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => is_string($model) ? $model : get_class($model),
            'auditable_id' => $modelId,
            'old_values' => $old ? json_encode($old) : null,
            'new_values' => $new ? json_encode($new) : null,
            'ip' => request()->ip(),
            'user_agent' => request()->header('User-Agent')
        ]);
    }
}

